<?php

namespace App\Filament\Pages;

use App\Contracts\Invernadero\DispositivosRepository;
use App\Contracts\Invernadero\LecturasRepository;
use App\Data\Sensor;
use App\Filament\Concerns\TieneEncabezado;
use App\Support\Simulados\Reloj;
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

    protected static ?string $title = 'Zona y dispositivos';

    protected ?string $subheading = 'Del sensor al dato: conoce la salud de tu conexión.';

    public function table(Table $table): Table
    {
        return $table
            ->records(function (): Collection {
                $conexion = app(DispositivosRepository::class)->nodo()->enLinea ? '✓ En línea' : '! Fuera de línea';

                return app(LecturasRepository::class)->sensores()->map(fn (Sensor $sensor): array => [
                    'nombre' => $sensor->nombre.($sensor->opcional ? ' · Opcional' : ''),
                    'tipo' => $sensor->tipo,
                    'unidad' => $sensor->unidad,
                    'valor' => $sensor->formatear(),
                    'estado' => $conexion.($sensor->estaEnRango() ? ' · En rango' : ' · Fuera de rango'),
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
                    $enLinea = app(DispositivosRepository::class)->comprobarConexion();

                    Notification::make()
                        ->title($enLinea ? 'El nodo ESP32 respondió' : 'El nodo ESP32 no respondió')
                        ->body($enLinea ? 'Conexión simulada: 6 sensores enviando datos.' : 'Se conserva la última lectura con su hora.')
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
        return [
            'nodo' => app(DispositivosRepository::class)->nodo(),
            'totalSensores' => app(LecturasRepository::class)->sensores()->count(),
            'ahora' => Reloj::ahora(),
        ];
    }
}
