<?php

namespace App\Filament\Pages;

use App\Contracts\Invernadero\ActuadoresRepository;
use App\Contracts\Invernadero\AlertasRepository;
use App\Contracts\Invernadero\DispositivosRepository;
use App\Contracts\Invernadero\InvernaderoRepository;
use App\Contracts\Invernadero\LecturasRepository;
use App\Data\Sensor;
use App\Filament\Concerns\ControlaActuadores;
use App\Filament\Concerns\TieneEncabezado;
use App\Support\Reloj;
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
        return ['icono' => 'refresh-cw', 'texto' => "Actualización automática · {$this->segundosDeSondeo()} s"];
    }

    /**
     * Los datos reales se consultan con menos frecuencia por la distancia a Supabase.
     */
    private function segundosDeSondeo(): int
    {
        return config('invernadero.fuente') === 'real' ? 10 : 5;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $ahora = Reloj::ahora();
        $lecturas = app(LecturasRepository::class);
        $sensores = $lecturas->sensores();
        $disponibles = $sensores->filter(fn (Sensor $sensor): bool => $sensor->disponible());

        return [
            'ahora' => $ahora,
            'sensores' => $sensores,
            'segundosDeSondeo' => $this->segundosDeSondeo(),
            'invernadero' => app(InvernaderoRepository::class)->actual(),
            'disponibles' => $disponibles->count(),
            'enRango' => $disponibles->filter(fn (Sensor $sensor): bool => $sensor->estaEnRango())->count(),
            'tendencias' => $lecturas
                ->series($sensores->keys()->all(), $ahora->subHours(6), $ahora, 'lectura')
                ->map(fn (Collection $serie): Collection => $serie->values()),
            'graficables' => self::GRAFICABLES,
            'sensorElegido' => $sensores[$this->sensorGrafica],
            'hayGrafica' => $lecturas->series([$this->sensorGrafica], $ahora->subDay(), $ahora, 'dia')[$this->sensorGrafica]->isNotEmpty(),
            // Al cambiar de tramo, la gráfica se vuelve a crear con las lecturas nuevas.
            'tramoGrafica' => intdiv($ahora->getTimestamp(), 900),
            'nodo' => app(DispositivosRepository::class)->nodo(),
            'alertas' => app(AlertasRepository::class)->todas()->take(3),
            'actuadores' => app(ActuadoresRepository::class)->todos(),
        ];
    }
}
