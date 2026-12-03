<?php

namespace App\Support\Simulados;

use App\Contracts\Invernadero\LecturasRepository;
use App\Contracts\Invernadero\UmbralesRepository;
use App\Data\Lectura;
use App\Data\Resumen;
use App\Data\Sensor;
use App\Support\Reloj;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

final class LecturasSimuladas implements LecturasRepository
{
    /**
     * Lecturas del aire del 23 oct, cada 15 minutos desde las 00:15 hasta las 12:00.
     */
    private const array TEMPERATURA_HOY = [
        23.3, 23.1, 22.9, 22.6, 22.3, 21.6, 20.9, 20.4, 20.1, 20.6, 21.2, 21.6,
        22.0, 22.4, 22.7, 23.0, 23.3, 23.5, 23.7, 23.9, 24.0, 24.1, 24.2, 24.3,
        24.4, 24.4, 24.5, 24.5, 24.6, 24.6, 24.7, 24.8, 24.9, 25.0, 25.2, 25.4,
        25.6, 25.9, 26.4, 26.9, 29.1, 28.2, 26.9, 25.9, 25.2, 24.8, 24.5, 24.3,
    ];

    private const array TEMPERATURA_DIARIA = [
        '2026-10-17' => 24.2,
        '2026-10-18' => 23.5,
        '2026-10-19' => 24.8,
        '2026-10-20' => 25.1,
        '2026-10-21' => 24.6,
        '2026-10-22' => 23.8,
    ];

    /**
     * Curva de un día para cada sensor: pares de hora y valor entre los que se interpola.
     */
    private const array CURVAS = [
        'humedad_aire' => [[0, 78], [6, 76], [10.25, 60], [11, 70], [12, 68], [15, 58], [18, 66], [24, 78]],
        'humedad_suelo' => [[0, 46], [6, 42], [8.5, 40.2], [8.75, 38], [9, 42], [12, 42], [18, 48], [24, 46]],
        'luz' => [[0, 0], [6, 0], [8, 6000], [10, 15200], [11, 17300], [12, 18500], [13, 21000], [16, 14000], [18.5, 0], [24, 0]],
        'temperatura_suelo' => [[0, 20], [2.25, 19.6], [3, 19.8], [6, 20.4], [8, 20.9], [9, 21.5], [10.25, 22], [12, 21.5], [15, 22.5], [18, 21.8], [24, 20]],
        'co2' => [[0, 780], [6, 820], [9, 700], [11, 635], [12, 620], [15, 560], [18, 600], [24, 780]],
    ];

    public function __construct(private readonly UmbralesRepository $umbrales) {}

    public function sensores(): Collection
    {
        $umbrales = $this->umbrales->actuales();

        return collect([
            new Sensor('temperatura_aire', 'Temperatura del aire', 'Aire', 'DHT22 · Aire', '°C', 1, 'thermometer', '#a2b447', 24.3, 0.4, $umbrales->temperaturaMinima, $umbrales->temperaturaMaxima, 'Ideal'),
            new Sensor('humedad_aire', 'Humedad del aire', 'Aire', 'DHT22 · Aire', '%', 0, 'droplets', '#516f7a', 68, -2, $umbrales->humedadAireMinima, $umbrales->humedadAireMaxima, 'Referencia'),
            new Sensor('humedad_suelo', 'Humedad del suelo', 'Suelo', 'Capacitivo · Suelo', '%', 0, 'waves', '#516f7a', 42, 4, $umbrales->humedadMinima, $umbrales->humedadMaxima, 'Ideal'),
            new Sensor('luz', 'Luz', 'Luz', 'BH1750 · Luz', 'lux', 0, 'sun', '#556f30', 18500, 1200, $umbrales->luzMinima, $umbrales->luzMaxima, $umbrales->luzMaxima === null ? 'Mínimo' : 'Ideal'),
            new Sensor('temperatura_suelo', 'Temperatura del suelo', 'Suelo', 'DS18B20 · Suelo', '°C', 1, 'sprout', '#362f22', 21.5, 0.2, 18, 25, 'Referencia'),
            new Sensor('co2', 'CO₂', 'CO₂', 'MH-Z19B · CO₂', 'ppm', 0, 'wind', '#6a784d', 620, -15, $umbrales->co2Minimo, $umbrales->co2Maximo, 'Referencia', opcional: true),
        ])->keyBy('clave');
    }

    public function series(array $sensores, CarbonImmutable $desde, CarbonImmutable $hasta, string $agrupar): Collection
    {
        return collect($sensores)->mapWithKeys(fn (string $sensor): array => [
            $sensor => $this->lecturas($sensor, $desde, $hasta)
                ->groupBy(fn (Lectura $lectura): string => match ($agrupar) {
                    'dia' => $lectura->fecha->subMinute()->format('Y-m-d 00:00'),
                    'hora' => $lectura->fecha->subMinute()->format('Y-m-d H:00'),
                    default => $lectura->fecha->format('Y-m-d H:i'),
                })
                ->map(fn (Collection $grupo): float => $grupo->avg('valor')),
        ]);
    }

    public function resumen(Sensor $sensor, CarbonImmutable $desde, CarbonImmutable $hasta): Resumen
    {
        $lecturas = $this->lecturas($sensor->clave, $desde, $hasta);

        return new Resumen(
            $lecturas->sortBy('valor')->first(),
            $lecturas->sortByDesc('valor')->first(),
            $lecturas->avg('valor'),
            $lecturas->count(),
            $lecturas->filter(fn (Lectura $lectura): bool => $sensor->estaEnRango($lectura->valor))->count(),
        );
    }

    public function pagina(array $sensores, CarbonImmutable $desde, CarbonImmutable $hasta, int $pagina, int $porPagina): LengthAwarePaginator
    {
        $lecturas = $this->recorrer($sensores, $desde, $hasta);

        return new LengthAwarePaginator($lecturas->forPage($pagina, $porPagina), $lecturas->count(), $porPagina, $pagina);
    }

    /**
     * @return Collection<int, Lectura>
     */
    public function recorrer(array $sensores, CarbonImmutable $desde, CarbonImmutable $hasta): Collection
    {
        return collect($sensores)
            ->flatMap(fn (string $sensor): Collection => $this->lecturas($sensor, $desde, $hasta))
            ->sortByDesc('fecha')
            ->values();
    }

    public function primerDia(): CarbonImmutable
    {
        return Reloj::ahora()->startOfDay()->subDays(29);
    }

    /**
     * @return Collection<int, Lectura>
     */
    private function lecturas(string $sensor, CarbonImmutable $desde, CarbonImmutable $hasta): Collection
    {
        $hasta = $hasta->min(Reloj::ahora());
        $lecturas = collect();

        for ($fecha = $desde->addMinutes(15); $fecha <= $hasta; $fecha = $fecha->addMinutes(15)) {
            $lecturas->push(new Lectura($sensor, $fecha, $this->valor($sensor, $fecha)));
        }

        return $lecturas;
    }

    public function promediosDiarios(string $sensor, int $dias): Collection
    {
        $hoy = Reloj::ahora()->startOfDay();

        return collect(range($dias - 1, 0))->mapWithKeys(function (int $haceDias) use ($hoy, $sensor): array {
            $dia = $hoy->subDays($haceDias);

            return [$dia->toDateString() => (float) $this->lecturas($sensor, $dia, $dia->addDay())->avg('valor')];
        });
    }

    private function valor(string $sensor, CarbonImmutable $fecha): float
    {
        // La lectura de las 00:00 cierra el día anterior.
        $dia = $fecha->subMinute()->startOfDay();
        $hora = $dia->diffInMinutes($fecha) / 60;
        $esHoy = $dia->isSameDay(Reloj::ahora());

        if ($sensor === 'temperatura_aire') {
            if ($esHoy) {
                return self::TEMPERATURA_HOY[(int) round($hora * 4) - 1];
            }

            $promedio = self::TEMPERATURA_DIARIA[$dia->toDateString()] ?? 24 + 0.6 * sin($dia->dayOfYear);

            return round($promedio + 1.5 * sin(2 * M_PI * ($hora - 9) / 24), 1);
        }

        $variacion = $esHoy ? 1 : 1 + 0.02 * sin($dia->dayOfYear);

        return round($this->interpolar(self::CURVAS[$sensor], $hora) * $variacion, $sensor === 'temperatura_suelo' ? 1 : 0);
    }

    /**
     * @param  array<int, array{0: float|int, 1: float|int}>  $curva
     */
    private function interpolar(array $curva, float $hora): float
    {
        foreach ($curva as $indice => [$horaFin, $valorFin]) {
            if ($indice > 0 && $hora <= $horaFin) {
                [$horaInicio, $valorInicio] = $curva[$indice - 1];

                return $valorInicio + ($valorFin - $valorInicio) * ($hora - $horaInicio) / ($horaFin - $horaInicio);
            }
        }

        return (float) $curva[0][1];
    }
}
