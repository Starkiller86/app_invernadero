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
     * Incluye siempre las magnitudes del diseño: sin sensor en la zona, quedan sin información.
     */
    public function sensores(): Collection
    {
        $porClave = $this->porClave();

        return collect(self::MAGNITUDES)
            ->mapWithKeys(fn (array $magnitud, string $codigo): array => [
                $magnitud[0] => $porClave->get($magnitud[0]) ?? $codigo,
            ])
            ->union($porClave)
            ->map(fn (SensorModelo|string $sensor, string $clave): Sensor => $this->convertir($clave, $sensor));
    }

    public function series(array $sensores, CarbonImmutable $desde, CarbonImmutable $hasta, string $agrupar): Collection
    {
        $claves = $this->ids($sensores)->flip();
        $tramo = $this->tramo($agrupar);

        $promedios = $this->consulta($sensores, $desde, $hasta)
            ->selectRaw("sensor_id, {$tramo} as tramo, avg(valor) as promedio")
            ->groupByRaw("sensor_id, {$tramo}")
            ->orderBy('tramo')
            ->toBase()
            ->get()
            ->groupBy(fn (object $fila): string => $claves[$fila->sensor_id]);

        return collect($sensores)->mapWithKeys(fn (string $clave): array => [
            $clave => $promedios->get($clave, collect())->mapWithKeys(
                fn (object $fila): array => [$fila->tramo => (float) $fila->promedio],
            ),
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
        $claves = $this->ids($sensores)->flip();

        return $this->consulta($sensores, $desde, $hasta)
            ->orderByDesc('fecha_hora')
            ->orderByDesc('id')
            ->paginate($porPagina, page: $pagina)
            ->through(fn (LecturaModelo $lectura): Lectura => $this->lectura($claves[$lectura->sensor_id], $lectura));
    }

    public function recorrer(array $sensores, CarbonImmutable $desde, CarbonImmutable $hasta): iterable
    {
        $claves = $this->ids($sensores)->flip();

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
            ->whereIn('sensor_id', $this->contexto->sensores()->modelKeys())
            ->min('fecha_hora');

        return $primera === null
            ? Reloj::ahora()->startOfDay()
            : CarbonImmutable::parse($primera)->setTimezone(config('app.timezone'))->startOfDay();
    }

    /**
     * El primer sensor de cada magnitud usa la clave del diseño; los siguientes agregan su id.
     *
     * @return Collection<string, SensorModelo>
     */
    private function porClave(): Collection
    {
        $porClave = collect();

        foreach ($this->contexto->sensores() as $sensor) {
            $codigo = $sensor->magnitud?->codigo ?? 'SENSOR';
            $clave = self::MAGNITUDES[$codigo][0] ?? Str::slug($codigo, '_');

            $porClave->put($porClave->has($clave) ? "{$clave}_{$sensor->id}" : $clave, $sensor);
        }

        return $porClave;
    }

    private function convertir(string $clave, SensorModelo|string $sensor): Sensor
    {
        $codigo = is_string($sensor) ? $sensor : ($sensor->magnitud?->codigo ?? 'SENSOR');
        $modelo = is_string($sensor) ? null : $sensor;
        $nombreBase = $modelo?->magnitud?->nombre ?? $codigo;
        [, $nombre, $nombreCorto, $unidad, $decimales, $icono, $color] = self::MAGNITUDES[$codigo]
            ?? [$clave, $nombreBase, $nombreBase, $modelo?->magnitud?->unidad ?? '', 1, 'radio', '#6a784d'];

        // Los sensores repetidos en la zona se distinguen por su código.
        if ($modelo !== null && Str::endsWith($clave, "_{$modelo->id}")) {
            $nombre .= " · {$modelo->codigo}";
            $nombreCorto .= " · {$modelo->codigo}";
        }

        $umbral = $this->contexto->umbral($codigo);
        $actual = $modelo?->lecturaActual;
        $vigente = $actual !== null
            && $actual->fecha_hora >= Reloj::ahora()->subSeconds($modelo->dispositivo->toleranciaSegundos());
        $anterior = $vigente ? $this->haceUnaHora()->get($modelo->id) : null;

        return new Sensor(
            $clave,
            $nombre,
            $nombreCorto,
            $modelo === null ? 'Sin sensor en esta zona' : ($modelo->modelo ?: $modelo->codigo),
            $modelo?->magnitud?->unidad ?? $unidad,
            $decimales,
            $icono,
            $color,
            $actual?->valor,
            $anterior === null ? null : round($actual->valor - $anterior, $decimales),
            $umbral?->minimo,
            $umbral?->maximo,
            'Ideal',
            fecha: $actual?->fecha_hora,
            vigente: $vigente,
            dispositivo: $modelo?->dispositivo->nombre ?? '',
        );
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
            ->whereIn('sensor_id', $this->contexto->sensores()->modelKeys())
            ->whereBetween('fecha_hora', [$ahora->subMinutes(70), $ahora->subMinutes(50)])
            ->selectRaw('sensor_id, avg(valor) as promedio')
            ->groupBy('sensor_id')
            ->toBase()
            ->pluck('promedio', 'sensor_id')
            ->map(fn (mixed $promedio): float => (float) $promedio);
    }

    /**
     * @param  array<int, string>  $claves
     * @return Collection<string, int>
     */
    private function ids(array $claves): Collection
    {
        return $this->porClave()->only($claves)->map(fn (SensorModelo $sensor): int => $sensor->id);
    }

    /**
     * @param  array<int, string>  $sensores
     * @return Builder<LecturaModelo>
     */
    private function consulta(array $sensores, CarbonImmutable $desde, CarbonImmutable $hasta): Builder
    {
        return LecturaModelo::query()
            ->whereIn('sensor_id', $this->ids($sensores)->values())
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
