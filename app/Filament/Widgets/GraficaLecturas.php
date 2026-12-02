<?php

namespace App\Filament\Widgets;

use App\Contracts\Invernadero\LecturasRepository;
use App\Data\Lectura;
use App\Data\Sensor;
use Carbon\CarbonImmutable;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Collection;
use Illuminate\Support\Js;
use Livewire\Attributes\Locked;

class GraficaLecturas extends ChartWidget
{
    /**
     * @var array<int, string>
     */
    #[Locked]
    public array $sensores = [];

    #[Locked]
    public string $desde = '';

    #[Locked]
    public string $hasta = '';

    /**
     * Acepta `lectura` (sin agrupar), `hora` o `dia`.
     */
    #[Locked]
    public string $agrupar = 'lectura';

    protected ?string $pollingInterval = null;

    protected ?string $maxHeight = '220px';

    protected function getType(): string
    {
        return 'line';
    }

    /**
     * @return array{datasets: array<int, array<string, mixed>>, labels: array<int, string>}
     */
    protected function getData(): array
    {
        $sensores = $this->sensoresElegidos();
        $series = $sensores->map(fn (Sensor $sensor): Collection => $this->serie($sensor));
        $etiquetas = $series->first()?->keys() ?? collect();
        $principal = $sensores->first();

        $datasets = $sensores->map(fn (Sensor $sensor, string $clave): array => [
            'label' => $sensor->nombreCorto,
            'data' => $series[$clave]->values()->all(),
            'borderColor' => $sensor->color,
            'backgroundColor' => $sensor->color,
            'borderWidth' => 2.5,
            'pointRadius' => $etiquetas->count() === 1 ? 4 : 0,
            'pointHitRadius' => 8,
            'tension' => 0.35,
            'fill' => false,
        ])->values();

        foreach (['Mínimo' => $principal?->minimo, 'Máximo' => $principal?->maximo] as $nombre => $limite) {
            if ($limite === null) {
                continue;
            }

            $datasets->push([
                'label' => $nombre,
                'data' => array_fill(0, $etiquetas->count(), $limite),
                'borderColor' => '#6a784d',
                'backgroundColor' => 'rgba(239, 244, 189, 0.75)',
                'borderWidth' => 1,
                'borderDash' => [3, 3],
                'pointRadius' => 0,
                'pointHitRadius' => 0,
                'pointHoverRadius' => 0,
                'fill' => $nombre === 'Máximo' && $principal->minimo !== null ? '-1' : false,
            ]);
        }

        return ['datasets' => $datasets->all(), 'labels' => $etiquetas->all()];
    }

    protected function getOptions(): RawJs
    {
        $sensores = $this->sensoresElegidos()->values();
        $principal = $sensores->first();

        $configuracion = Js::from([
            'series' => $sensores->map(fn (Sensor $sensor): array => [
                'unidad' => $sensor->unidad,
                'decimales' => $sensor->decimales,
                'minimo' => $sensor->minimo,
                'maximo' => $sensor->maximo,
            ])->all(),
            'limites' => collect(['Mín.' => $principal?->minimo, 'Máx.' => $principal?->maximo])
                ->whereNotNull()
                ->map(fn (float $limite, string $nombre): array => [
                    'value' => $limite,
                    'label' => "{$nombre} {$principal->compacto($limite)} {$principal->unidad}",
                ])
                ->values()
                ->all(),
            'escala' => match ($principal?->unidad) {
                '°C' => ['suggestedMin' => 16, 'suggestedMax' => 32, 'ticks' => ['stepSize' => 4]],
                '%' => ['min' => 0, 'max' => 100],
                default => ['beginAtZero' => true],
            },
        ]);

        return RawJs::make(<<<JS
            ((config) => ({
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#33432b',
                        titleColor: '#eff4bd',
                        bodyColor: '#ffffff',
                        borderWidth: 0,
                        padding: 12,
                        cornerRadius: 10,
                        displayColors: false,
                        filter: (item) => item.datasetIndex < config.series.length,
                        callbacks: {
                            label: (item) => {
                                const serie = config.series[item.datasetIndex]
                                const valor = item.parsed.y
                                const fueraDeRango = (serie.minimo !== null && valor < serie.minimo) || (serie.maximo !== null && valor > serie.maximo)
                                const texto = valor.toLocaleString('en-US', { minimumFractionDigits: serie.decimales, maximumFractionDigits: serie.decimales })

                                return item.dataset.label + ' ' + texto + ' ' + serie.unidad + (fueraDeRango ? ' · Fuera de rango' : '')
                            },
                        },
                    },
                },
                scales: {
                    x: {
                        grid: { display: false },
                        border: { color: '#dec59e' },
                        ticks: { color: '#6a784d', font: { size: 10 }, maxTicksLimit: 7, maxRotation: 0 },
                    },
                    y: {
                        ...config.escala,
                        grid: { color: 'rgba(222, 197, 158, 0.5)' },
                        border: { display: false },
                        ticks: { color: '#6a784d', font: { size: 10 }, maxTicksLimit: 6, ...config.escala.ticks },
                    },
                    limites: {
                        position: 'right',
                        display: config.limites.length > 0,
                        grid: { display: false },
                        border: { display: false },
                        afterDataLimits: (escala) => {
                            escala.min = escala.chart.scales.y.min
                            escala.max = escala.chart.scales.y.max
                        },
                        afterBuildTicks: (escala) => {
                            escala.ticks = config.limites.map((limite) => ({ value: limite.value }))
                        },
                        ticks: {
                            color: '#33432b',
                            autoSkip: false,
                            font: { size: 10, weight: 600 },
                            callback: (valor) => config.limites.find((limite) => limite.value === valor)?.label,
                        },
                    },
                },
            }))({$configuracion})
        JS);
    }

    /**
     * @return Collection<string, Sensor>
     */
    private function sensoresElegidos(): Collection
    {
        return app(LecturasRepository::class)->sensores()->only($this->sensores);
    }

    /**
     * @return Collection<string, float>
     */
    private function serie(Sensor $sensor): Collection
    {
        $desde = CarbonImmutable::parse($this->desde);
        $hasta = CarbonImmutable::parse($this->hasta);
        $formato = $desde->isSameDay($hasta) ? 'H:i' : 'j M · H:i';

        return app(LecturasRepository::class)
            ->lecturas($sensor->clave, $desde, $hasta)
            ->groupBy(fn (Lectura $lectura): string => match ($this->agrupar) {
                'dia' => $lectura->fecha->subMinute()->translatedFormat('j M'),
                'hora' => $lectura->fecha->subMinute()->translatedFormat('j M · H:00'),
                default => $lectura->fecha->translatedFormat($formato),
            })
            ->map(fn (Collection $grupo): float => round($grupo->avg('valor'), $sensor->decimales));
    }
}
