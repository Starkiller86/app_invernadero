<?php

namespace App\Filament\Pages;

use App\Contracts\Invernadero\ActuadoresRepository;
use App\Contracts\Invernadero\AlertasRepository;
use App\Contracts\Invernadero\DispositivosRepository;
use App\Contracts\Invernadero\LecturasRepository;
use App\Data\Sensor;
use App\Filament\Concerns\ControlaActuadores;
use App\Filament\Concerns\TieneEncabezado;
use App\Support\Simulados\Reloj;
use BackedEnum;
use Filament\Pages\Dashboard as DashboardBase;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;

class Dashboard extends DashboardBase
{
    use ControlaActuadores;
    use TieneEncabezado;

    /**
     * Sensores que se pueden graficar, con el texto de su opción.
     */
    private const array GRAFICABLES = [
        'temperatura_aire' => 'Temperatura',
        'humedad_aire' => 'Humedad',
        'luz' => 'Luz',
        'co2' => 'CO₂',
    ];

    #[Locked]
    public string $sensorGrafica = 'temperatura_aire';

    protected string $view = 'filament.pages.dashboard';

    protected static string|BackedEnum|null $navigationIcon = 'inv-layout-dashboard';

    protected static ?string $navigationLabel = 'Dashboard';

    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'Dashboard en vivo';

    protected ?string $subheading = 'Una mirada al equilibrio de tu cultivo, en este momento.';

    public function graficar(string $sensor): void
    {
        if (array_key_exists($sensor, self::GRAFICABLES)) {
            $this->sensorGrafica = $sensor;
        }
    }

    protected function insignia(): ?array
    {
        $intervalo = app(DispositivosRepository::class)->nodo()->intervaloSegundos;

        return ['icono' => 'refresh-cw', 'texto' => "Actualización automática · {$intervalo} s"];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $ahora = Reloj::ahora();
        $lecturas = app(LecturasRepository::class);
        $sensores = $lecturas->sensores();

        return [
            'ahora' => $ahora,
            'sensores' => $sensores,
            'enRango' => $sensores->filter(fn (Sensor $sensor): bool => $sensor->estaEnRango())->count(),
            'tendencias' => $sensores->map(
                fn (Sensor $sensor): Collection => $lecturas->lecturas($sensor->clave, $ahora->subHours(6), $ahora)->pluck('valor'),
            ),
            'graficables' => self::GRAFICABLES,
            'sensorElegido' => $sensores[$this->sensorGrafica],
            'nodo' => app(DispositivosRepository::class)->nodo(),
            'alertas' => app(AlertasRepository::class)->todas()->take(3),
            'actuadores' => app(ActuadoresRepository::class)->todos(),
        ];
    }
}
