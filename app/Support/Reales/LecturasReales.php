<?php

namespace App\Support\Reales;

use App\Contracts\Invernadero\LecturasRepository;
use App\Data\Lectura;
use App\Data\Resumen;
use App\Data\Sensor;
use App\Models\Invernadero\Lectura as LecturaModelo;
use App\Models\Invernadero\Sensor as SensorModelo;
use App\Support\Reloj;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

final class LecturasReales implements LecturasRepository
{
    /**
     * Código de magnitud => clave, nombre, nombre corto, decimales, icono y color.
     */
    private const array MAGNITUDES = [
        'TEMP' => ['temperatura_aire', 'Temperatura del aire', 'Aire', '°C', 1, 'thermometer', '#a2b447'],
        'HUM_AMB' => ['humedad_aire', 'Humedad del aire', 'Aire', '%', 0, 'droplets', '#516f7a'],
        'HUM_SUELO' => ['humedad_suelo', 'Humedad del suelo', 'Suelo', '%', 0, 'waves', '#516f7a'],
        'LUZ' => ['luz', 'Luz', 'Luz', 'lux', 0, 'sun', '#556f30'],
        'TEMP_SUELO' => ['temperatura_suelo', 'Temperatura del suelo', 'Suelo', '°C', 1, 'sprout', '#362f22'],
        'CO2' => ['co2', 'CO₂', 'CO₂', 'ppm', 0, 'wind', '#6a784d'],
    ];

    /**
     * @var Collection<string, float>|null
     */
    private ?Collection $haceUnaHora = null;

    public function __construct(private readonly Contexto $contexto) {}

    /**
     * Un dato por magnitud. Incluye siempre las del diseño: sin sensor, quedan sin información.
     */
    public function sensores(): Collection
    {
        $codigos = collect(self::MAGNITUDES)->mapWithKeys(fn (array $magnitud, string $codigo): array => [$magnitud[0] => $codigo]);
        $porClave = $this->porClave();

        return $codigos
            ->union($porClave->map(fn (Collection $sensores): string => $this->codigo($sensores->first())))
            ->map(fn (string $codigo, string $clave): Sensor => $this->convertir($clave, $codigo, $porClave->get($clave, collect())));
    }

    /**
     * Cada sensor pesa lo mismo en el tramo, aunque haya enviado más lecturas que los demás.
     */
    public function series(array $sensores, CarbonImmutable $desde, CarbonImmutable $hasta, string $agrupar): Collection
    {
        $claves = $this->clavesPorId($sensores);
        $tramo = $this->tramo($agrupar);

        $promedios = $this->consulta($sensores, $desde, $hasta)
            ->selectRaw("sensor_id, {$tramo} as tramo, avg(valor) as promedio")
            ->groupByRaw("sensor_id, {$tramo}")
            ->orderBy('tramo')
            ->toBase()
            ->get()
            ->groupBy(fn (object $fila): string => $claves[$fila->sensor_id]);

        return collect($sensores)->mapWithKeys(fn (string $clave): array => [
            $clave => $promedios->get($clave, collect())
                ->groupBy('tramo')
                ->map(fn (Collection $filas): float => (float) $filas->avg('promedio')),
        ]);
    }

    public function resumen(Sensor $sensor, CarbonImmutable $desde, CarbonImmutable $hasta): Resumen
    {
        $consulta = fn (): Builder => $this->consulta([$sensor->clave], $desde, $hasta);

        $totales = $consulta()
            ->selectRaw('count(*) as total, avg(valor) as promedio')
            ->selectRaw(
                'sum(case when valor >= ? and valor <= ? then 1 else 0 end) as en_rango',
                [$sensor->minimo ?? -999999, $sensor->maximo ?? 999999],
            )
            ->toBase()
            ->first();

        if ((int) $totales->total === 0) {
            return new Resumen(null, null, null, 0, 0);
        }

        return new Resumen(
            $this->lectura($sensor->clave, $consulta()->orderBy('valor')->orderBy('fecha_hora')->first()),
            $this->lectura($sensor->clave, $consulta()->orderByDesc('valor')->orderBy('fecha_hora')->first()),
            (float) $totales->promedio,
            (int) $totales->total,
            (int) $totales->en_rango,
        );
    }

    public function pagina(array $sensores, CarbonImmutable $desde, CarbonImmutable $hasta, int $pagina, int $porPagina): LengthAwarePaginator
    {
        $claves = $this->clavesPorId($sensores);

        return $this->consulta($sensores, $desde, $hasta)
            ->orderByDesc('fecha_hora')
            ->orderByDesc('id')
            ->paginate($porPagina, page: $pagina)
            ->through(fn (LecturaModelo $lectura): Lectura => $this->lectura($claves[$lectura->sensor_id], $lectura));
    }

    public function recorrer(array $sensores, CarbonImmutable $desde, CarbonImmutable $hasta): iterable
    {
        $claves = $this->clavesPorId($sensores);

        return $this->consulta($sensores, $desde, $hasta)
            ->lazyByIdDesc(2000)
            ->map(fn (LecturaModelo $lectura): Lectura => $this->lectura($claves[$lectura->sensor_id], $lectura));
    }

    public function promediosDiarios(string $sensor, int $dias): Collection
    {
        $ahora = Reloj::ahora();
        $hoy = $ahora->startOfDay();
        $promedios = $this->series([$sensor], $hoy->subDays($dias - 1), $ahora, 'dia')[$sensor];

        return collect(range($dias - 1, 0))->mapWithKeys(function (int $haceDias) use ($hoy, $promedios): array {
            $dia = $hoy->subDays($haceDias)->toDateString();

            return [$dia => $promedios->get("{$dia} 00:00")];
        });
    }

    public function primerDia(): CarbonImmutable
    {
        $primera = LecturaModelo::query()
            ->whereIn('sensor_id', $this->contexto->sensores()->pluck('id'))
            ->min('fecha_hora');

        return $primera === null
            ? Reloj::ahora()->startOfDay()
            : CarbonImmutable::parse($primera)->setTimezone(config('app.timezone'))->startOfDay();
    }

    /**
     * @return Collection<string, Collection<int, SensorModelo>>
     */
    private function porClave(): Collection
    {
        return $this->contexto->sensores()->groupBy(function (SensorModelo $sensor): string {
            $codigo = $this->codigo($sensor);

            return self::MAGNITUDES[$codigo][0] ?? Str::slug($codigo, '_');
        })->toBase();
    }

    private function codigo(SensorModelo $sensor): string
    {
        return $sensor->magnitud?->codigo ?? 'SENSOR';
    }

    /**
     * El valor es el promedio de los sensores con lectura actual. Si ninguno la tiene, se conserva
     * la lectura más reciente con su fecha.
     *
     * @param  Collection<int, SensorModelo>  $sensores
     */
    private function convertir(string $clave, string $codigo, Collection $sensores): Sensor
    {
        $magnitud = $sensores->first()?->magnitud;
        $nombreBase = $magnitud?->nombre ?? $codigo;
        [, $nombre, $nombreCorto, $unidad, $decimales, $icono, $color] = self::MAGNITUDES[$codigo]
            ?? [$clave, $nombreBase, $nombreBase, '', 1, 'radio', '#6a784d'];

        $umbral = $this->contexto->umbral($codigo);
        $conLectura = $sensores->filter(fn (SensorModelo $sensor): bool => $sensor->lecturaActual !== null);
        $vigentes = $conLectura->filter(
            fn (SensorModelo $sensor): bool => $sensor->lecturaActual->fecha_hora >= Reloj::ahora()->subSeconds($sensor->dispositivo->toleranciaSegundos()),
        );
        $ultima = $conLectura->sortByDesc('lecturaActual.fecha_hora')->first()?->lecturaActual;
        $cambio = $vigentes
            ->filter(fn (SensorModelo $sensor): bool => $this->haceUnaHora()->has($sensor->id))
            ->avg(fn (SensorModelo $sensor): float => $sensor->lecturaActual->valor - $this->haceUnaHora()[$sensor->id]);

        return new Sensor(
            $clave,
            $nombre,
            $nombreCorto,
            $this->tipo($sensores),
            $magnitud?->unidad ?? $unidad,
            $decimales,
            $icono,
            $color,
            $vigentes->avg('lecturaActual.valor') ?? $ultima?->valor,
            $cambio === null ? null : round($cambio, $decimales),
            $umbral?->minimo,
            $umbral?->maximo,
            'Ideal',
            fecha: $ultima?->fecha_hora,
            vigente: $vigentes->isNotEmpty(),
            cantidad: $sensores->count(),
            enviando: $vigentes->count(),
        );
    }

    /**
     * @param  Collection<int, SensorModelo>  $sensores
     */
    private function tipo(Collection $sensores): string
    {
        if ($sensores->isEmpty()) {
            return 'Sin sensor registrado';
        }

        $modelos = $sensores->map(fn (SensorModelo $sensor): string => $sensor->modelo ?: $sensor->codigo)->unique()->implode(', ');

        return $modelos.($sensores->count() > 1 ? " · Promedio de {$sensores->count()} sensores" : '');
    }

    /**
     * Promedio de cada sensor hace entre 50 y 70 minutos.
     *
     * @return Collection<int, float>
     */
    private function haceUnaHora(): Collection
    {
        $ahora = Reloj::ahora();

        return $this->haceUnaHora ??= LecturaModelo::query()
            ->whereIn('sensor_id', $this->contexto->sensores()->pluck('id'))
            ->whereBetween('fecha_hora', [$ahora->subMinutes(70), $ahora->subMinutes(50)])
            ->selectRaw('sensor_id, avg(valor) as promedio')
            ->groupBy('sensor_id')
            ->toBase()
            ->pluck('promedio', 'sensor_id')
            ->map(fn (mixed $promedio): float => (float) $promedio);
    }

    /**
     * @param  array<int, string>  $claves
     * @return Collection<int, string>
     */
    private function clavesPorId(array $claves): Collection
    {
        return $this->porClave()
            ->only($claves)
            ->flatMap(fn (Collection $sensores, string $clave): array => $sensores
                ->map(fn (SensorModelo $sensor): array => ['id' => $sensor->id, 'clave' => $clave])
                ->all())
            ->pluck('clave', 'id');
    }

    /**
     * @param  array<int, string>  $sensores
     * @return Builder<LecturaModelo>
     */
    private function consulta(array $sensores, CarbonImmutable $desde, CarbonImmutable $hasta): Builder
    {
        return LecturaModelo::query()
            ->whereIn('sensor_id', $this->clavesPorId($sensores)->keys())
            ->where('fecha_hora', '>', $desde)
            ->where('fecha_hora', '<=', $hasta);
    }

    private function lectura(string $clave, LecturaModelo $lectura): Lectura
    {
        return new Lectura($clave, $lectura->fecha_hora, $lectura->valor);
    }

    /**
     * Expresión SQL con el inicio del tramo en hora local. SQLite solo se usa en las pruebas.
     */
    private function tramo(string $agrupar): string
    {
        $esPostgres = (new LecturaModelo)->getConnection()->getDriverName() === 'pgsql';

        return match (true) {
            $agrupar === 'dia' && $esPostgres => "to_char(fecha_hora, 'YYYY-MM-DD 00:00')",
            $agrupar === 'dia' => "strftime('%Y-%m-%d 00:00', fecha_hora)",
            $agrupar === 'hora' && $esPostgres => "to_char(fecha_hora, 'YYYY-MM-DD HH24:00')",
            $agrupar === 'hora' => "strftime('%Y-%m-%d %H:00', fecha_hora)",
            $esPostgres => "to_char(date_bin('15 minutes', fecha_hora, timestamptz '2000-01-01'), 'YYYY-MM-DD HH24:MI')",
            default => "strftime('%Y-%m-%d %H:', fecha_hora) || printf('%02d', strftime('%M', fecha_hora) / 15 * 15)",
        };
    }
}
