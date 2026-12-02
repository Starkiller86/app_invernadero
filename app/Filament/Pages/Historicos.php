<?php

namespace App\Filament\Pages;

use App\Contracts\Invernadero\LecturasRepository;
use App\Data\Lectura;
use App\Data\Sensor;
use App\Filament\Concerns\TieneEncabezado;
use App\Support\Simulados\Reloj;
use BackedEnum;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;
use Symfony\Component\HttpFoundation\StreamedResponse;

class Historicos extends Page implements HasTable
{
    use InteractsWithTable;
    use TieneEncabezado;

    private const array PERIODOS = [
        'hoy' => 'Hoy',
        '7_dias' => '7 días',
        '30_dias' => '30 días',
        'personalizado' => 'Personalizado',
    ];

    /**
     * @var array<int, string>
     */
    #[Locked]
    public array $sensoresElegidos = ['temperatura_aire', 'temperatura_suelo'];

    #[Locked]
    public string $periodo = 'hoy';

    #[Locked]
    public string $agrupar = 'hora';

    public ?string $fechaDesde = null;

    public ?string $fechaHasta = null;

    protected string $view = 'filament.pages.historicos';

    protected static string|BackedEnum|null $navigationIcon = 'inv-chart-no-axes-combined';

    protected static ?string $navigationLabel = 'Históricos';

    protected static ?int $navigationSort = 2;

    protected static ?string $title = 'Gráficas históricas';

    protected ?string $subheading = 'Encuentra patrones y conoce la evolución de tu Jitomate.';

    /**
     * Compara sensores de la misma unidad; elegir otra unidad empieza una selección nueva.
     */
    public function alternarSensor(string $clave): void
    {
        $sensores = app(LecturasRepository::class)->sensores();

        if (! $sensores->has($clave)) {
            return;
        }

        $mismaUnidad = $sensores[$clave]->unidad === $sensores[$this->sensoresElegidos[0]]->unidad;

        $this->sensoresElegidos = match (true) {
            ! $mismaUnidad => [$clave],
            $this->sensoresElegidos === [$clave] => [$clave],
            in_array($clave, $this->sensoresElegidos, true) => array_values(array_diff($this->sensoresElegidos, [$clave])),
            default => [...$this->sensoresElegidos, $clave],
        };

        $this->reiniciarRegistro();
    }

    public function elegirPeriodo(string $periodo): void
    {
        if (! array_key_exists($periodo, self::PERIODOS)) {
            return;
        }

        $this->periodo = $periodo;
        $this->fechaDesde ??= Reloj::ahora()->subDays(2)->toDateString();
        $this->fechaHasta ??= Reloj::ahora()->toDateString();

        $this->reiniciarRegistro();
    }

    public function elegirAgrupacion(string $agrupar): void
    {
        if (in_array($agrupar, ['hora', 'dia'], true)) {
            $this->agrupar = $agrupar;
        }
    }

    public function updatedFechaDesde(): void
    {
        $this->reiniciarRegistro();
    }

    public function updatedFechaHasta(): void
    {
        $this->reiniciarRegistro();
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(function (int $page, int|string $recordsPerPage): LengthAwarePaginator {
                $registros = $this->registros();
                $porPagina = (int) $recordsPerPage;

                return new LengthAwarePaginator(
                    $registros->forPage($page, $porPagina)->map($this->fila(...)),
                    $registros->count(),
                    $porPagina,
                    $page,
                );
            })
            ->columns([
                TextColumn::make('fecha')->label('Fecha / hora'),
                TextColumn::make('sensor')->label('Sensor'),
                TextColumn::make('valor')->label('Valor'),
                TextColumn::make('estado')->label('Estado'),
            ])
            ->paginationPageOptions([5, 10, 25])
            ->defaultPaginationPageOption(5);
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportar')
                ->label('Exportar CSV')
                ->icon('inv-download')
                ->action(fn (): StreamedResponse => $this->descargarCsv()),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $repositorio = app(LecturasRepository::class);
        $sensores = $repositorio->sensores();
        $elegidos = $this->elegidos();
        $principal = $elegidos->first();
        [$desde, $hasta] = $this->intervalo();
        $lecturas = $repositorio->lecturas($principal->clave, $desde, $hasta);
        $promedios = $repositorio->promediosDiarios($principal->clave, 7);
        $esHoy = $this->periodo === 'hoy';

        return [
            'sensores' => $sensores->groupBy('unidad')->flatten()->keyBy('clave'),
            'elegidos' => $elegidos,
            'principal' => $principal,
            'periodos' => self::PERIODOS,
            'desde' => $desde,
            'hasta' => $hasta,
            'fechaMinima' => $this->fechaMinima()->toDateString(),
            'fechaMaxima' => Reloj::ahora()->toDateString(),
            'agrupacionGrafica' => $esHoy && $this->agrupar === 'hora' ? 'lectura' : $this->agrupar,
            'textoAgrupacion' => match (true) {
                $this->agrupar === 'dia' => 'Promedio por día',
                $esHoy => 'Lecturas de 15 minutos',
                default => 'Promedio por hora',
            },
            'textoIntervalo' => $this->textoIntervalo($desde, $hasta),
            'minima' => $lecturas->sortBy('valor')->first(),
            'maxima' => $lecturas->sortByDesc('valor')->first(),
            'promedio' => (float) $lecturas->avg('valor'),
            'totalLecturas' => $lecturas->count(),
            'porcentajeEnRango' => (int) round(100 * $lecturas->filter(
                fn (Lectura $lectura): bool => $principal->estaEnRango($lectura->valor),
            )->count() / max($lecturas->count(), 1)),
            'promedios' => $promedios,
            'promedioMayor' => max($promedios->max(), 1),
        ];
    }

    /**
     * @return Collection<string, Sensor>
     */
    private function elegidos(): Collection
    {
        return app(LecturasRepository::class)->sensores()->only($this->sensoresElegidos);
    }

    /**
     * Lecturas de los sensores elegidos, de la más reciente a la más antigua.
     *
     * @return Collection<int, Lectura>
     */
    private function registros(): Collection
    {
        [$desde, $hasta] = $this->intervalo();

        return $this->elegidos()
            ->flatMap(fn (Sensor $sensor): Collection => app(LecturasRepository::class)->lecturas($sensor->clave, $desde, $hasta))
            ->sortByDesc('fecha')
            ->values();
    }

    /**
     * @return array{fecha: string, sensor: string, valor: string, estado: string}
     */
    private function fila(Lectura $lectura): array
    {
        $sensor = $this->elegidos()[$lectura->sensor];

        return [
            'fecha' => $lectura->fecha->translatedFormat('j M · H:i'),
            'sensor' => $sensor->nombre,
            'valor' => $sensor->formatear($lectura->valor),
            'estado' => $sensor->estaEnRango($lectura->valor) ? '✓ En rango' : '! Fuera de rango',
        ];
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private function intervalo(): array
    {
        $ahora = Reloj::ahora();
        $hoy = $ahora->startOfDay();

        if ($this->periodo === 'personalizado') {
            $desde = $this->fechaValida($this->fechaDesde);
            $hasta = $this->fechaValida($this->fechaHasta);

            return [$desde->min($hasta), $desde->max($hasta)->addDay()->min($ahora)];
        }

        return [
            match ($this->periodo) {
                '7_dias' => $hoy->subDays(6),
                '30_dias' => $hoy->subDays(29),
                default => $hoy,
            },
            $ahora,
        ];
    }

    private function fechaMinima(): CarbonImmutable
    {
        return Reloj::ahora()->startOfDay()->subDays(29);
    }

    /**
     * Limita la fecha al historial simulado; sin una fecha legible usa el día actual.
     */
    private function fechaValida(?string $fecha): CarbonImmutable
    {
        $hoy = Reloj::ahora()->startOfDay();

        try {
            $fecha = filled($fecha) ? CarbonImmutable::createFromFormat('!Y-m-d', $fecha) : $hoy;
        } catch (InvalidFormatException) {
            $fecha = $hoy;
        }

        return $fecha->max($this->fechaMinima())->min($hoy);
    }

    private function textoIntervalo(CarbonImmutable $desde, CarbonImmutable $hasta): string
    {
        return $desde->isSameDay($hasta)
            ? $desde->translatedFormat('j M Y')." · 00:00–{$hasta->format('H:i')} h"
            : "{$desde->translatedFormat('j M Y, H:i')} → {$hasta->translatedFormat('j M Y, H:i')} h";
    }

    private function reiniciarRegistro(): void
    {
        $this->resetPage($this->getTablePaginationPageName());
        $this->flushCachedTableRecords();
    }

    private function descargarCsv(): StreamedResponse
    {
        $sensores = $this->elegidos();
        $registros = $this->registros();

        return response()->streamDownload(function () use ($sensores, $registros): void {
            $salida = fopen('php://output', 'w');

            // La marca BOM permite que Excel reconozca los acentos.
            fwrite($salida, "\xEF\xBB\xBF");
            fputcsv($salida, ['Fecha y hora', 'Sensor', 'Valor', 'Unidad', 'Estado'], escape: '');

            foreach ($registros as $lectura) {
                $sensor = $sensores[$lectura->sensor];

                fputcsv($salida, [
                    $lectura->fecha->format('Y-m-d H:i'),
                    $sensor->nombre,
                    number_format($lectura->valor, $sensor->decimales, '.', ''),
                    $sensor->unidad,
                    $sensor->estaEnRango($lectura->valor) ? 'En rango' : 'Fuera de rango',
                ], escape: '');
            }

            fclose($salida);
        }, 'lecturas-'.Reloj::ahora()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
