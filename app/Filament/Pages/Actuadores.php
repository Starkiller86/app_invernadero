<?php

namespace App\Filament\Pages;

use App\Contracts\Invernadero\ActuadoresRepository;
use App\Contracts\Invernadero\DispositivosRepository;
use App\Data\AccionActuador;
use App\Enums\ModoActuador;
use App\Filament\Concerns\ControlaActuadores;
use App\Filament\Concerns\TieneEncabezado;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class Actuadores extends Page implements HasTable
{
    use ControlaActuadores;
    use InteractsWithTable;
    use TieneEncabezado;

    private const int EVENTOS_VISIBLES = 6;

    protected string $view = 'filament.pages.actuadores';

    protected static string|BackedEnum|null $navigationIcon = 'inv-sliders-horizontal';

    protected static ?string $navigationLabel = 'Actuadores';

    protected static ?int $navigationSort = 4;

    protected static ?string $title = 'Control de actuadores';

    protected ?string $subheading = 'Acompaña los ciclos naturales con acciones precisas.';

    public function cambiarModo(string $clave, string $modo): void
    {
        Gate::authorize('operar-invernadero');

        $modo = ModoActuador::tryFrom($modo);

        if ($modo !== null) {
            app(ActuadoresRepository::class)->cambiarModo($clave, $modo, auth()->user()->name);
        }
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(fn (): Collection => app(ActuadoresRepository::class)
                ->historial(self::EVENTOS_VISIBLES)
                ->map(fn (AccionActuador $accion): array => [
                    'fecha' => $accion->fecha->translatedFormat('j M · H:i'),
                    'actuador' => $accion->actuador,
                    'accion' => $accion->accion,
                    'origen' => $accion->origen,
                ]))
            ->columns([
                TextColumn::make('fecha')->label('Fecha / hora'),
                TextColumn::make('actuador')->label('Actuador'),
                TextColumn::make('accion')->label('Acción'),
                TextColumn::make('origen')->label('Origen'),
            ])
            ->emptyStateHeading('Sin acciones registradas')
            ->paginated(false);
    }

    protected function insignia(): ?array
    {
        return app(DispositivosRepository::class)->nodo()->enLinea
            ? ['icono' => 'wifi', 'texto' => 'Nodo ESP32 · En línea']
            : ['icono' => 'wifi-off', 'texto' => 'Nodo ESP32 · Fuera de línea', 'tono' => 'neutro'];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'actuadores' => app(ActuadoresRepository::class)->todos(),
            'puedeOperar' => Gate::allows('operar-invernadero'),
            'hayOrdenesEnviadas' => app(ActuadoresRepository::class)->todos()->contains('enviando', true),
            'eventosVisibles' => self::EVENTOS_VISIBLES,
        ];
    }
}
