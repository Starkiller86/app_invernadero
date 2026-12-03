<?php

namespace App\Filament\Pages;

use App\Contracts\Invernadero\DispositivosRepository;
use App\Contracts\Invernadero\InvernaderoRepository;
use App\Contracts\Invernadero\LecturasRepository;
use App\Data\Sensor;
use App\Filament\Concerns\TieneEncabezado;
use App\Support\Reloj;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Collection;

class Dispositivos extends Page implements HasTable
{
    use InteractsWithTable;
    use TieneEncabezado;

    protected string $view = 'filament.pages.dispositivos';

    protected static string|BackedEnum|null $navigationIcon = 'inv-cpu';

    protected static ?string $navigationLabel = 'Dispositivos';

    protected static ?int $navigationSort = 6;

    protected static ?string $title = 'Invernadero y dispositivos';

    protected ?string $subheading = 'Del sensor al dato: conoce la salud de tu conexión.';

    public function table(Table $table): Table
    {
        return $table
            ->records(function (): Collection {
                return app(LecturasRepository::class)->sensores()->map(fn (Sensor $sensor): array => [
                    'nombre' => $sensor->nombre.($sensor->opcional ? ' · Opcional' : ''),
                    'tipo' => $sensor->tipo,
                    'unidad' => $sensor->unidad,
                    'valor' => $sensor->valor === null ? Sensor::SIN_DATOS : $sensor->formatear($sensor->valor).($sensor->vigente ? '' : ' · '.Reloj::relativa($sensor->fecha)),
                    'estado' => match (true) {
                        ! $sensor->disponible() => '! '.Sensor::SIN_DATOS,
                        $sensor->estaEnRango() => '✓ En línea · En rango',
                        default => '✓ En línea · Fuera de rango',
                    },
                ]);
            })
            ->columns([
                TextColumn::make('nombre')->label('Sensor'),
                TextColumn::make('tipo')->label('Tipo'),
                TextColumn::make('unidad')->label('Unidad'),
                TextColumn::make('valor')->label('Último valor'),
                TextColumn::make('estado')->label('Estado'),
            ])
            ->paginated(false);
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('comprobar')
                ->label('Comprobar conexión')
                ->icon('inv-refresh-cw')
                ->color('gray')
                ->action(function (): void {
                    $dispositivos = app(DispositivosRepository::class);
                    $enLinea = $dispositivos->comprobarConexion();
                    $esSimulada = config('invernadero.fuente') !== 'real';
                    $servidor = match ($dispositivos->servidorDisponible()) {
                        true => ' El servidor de lecturas responde.',
                        false => ' El servidor de lecturas no responde.',
                        null => '',
                    };

                    Notification::make()
                        ->title($enLinea ? 'Los nodos ESP32 están en línea' : 'Hay nodos ESP32 sin conexión reciente')
                        ->body(($enLinea
                            ? ($esSimulada ? 'Conexión simulada: 6 sensores enviando datos.' : 'Se recibió información reciente de todos los nodos del invernadero.')
                            : 'Se conserva la última lectura con su hora.').$servidor)
                        ->status($enLinea ? 'success' : 'danger')
                        ->send();
                }),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $nodos = app(DispositivosRepository::class)->nodos();
        $sensores = app(LecturasRepository::class)->sensores();

        return [
            'invernadero' => app(InvernaderoRepository::class)->actual(),
            'nodos' => $nodos,
            'nodo' => app(DispositivosRepository::class)->nodo(),
            'enLinea' => $nodos->where('enLinea', true)->count(),
            'totalSensores' => $sensores->whereNotNull('valor')->sum('cantidad'),
            'sensoresActivos' => $sensores->filter(fn (Sensor $sensor): bool => $sensor->disponible())->sum('enviando'),
            'ahora' => Reloj::ahora(),
        ];
    }
}
