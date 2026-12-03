<?php

namespace App\Filament\Pages;

use App\Contracts\Invernadero\AlertasRepository;
use App\Contracts\Invernadero\LecturasRepository;
use App\Data\Alerta;
use App\Data\Sensor;
use App\Enums\NivelAlerta;
use App\Filament\Concerns\TieneEncabezado;
use App\Support\Reloj;
use BackedEnum;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;

class Alertas extends Page
{
    use TieneEncabezado;

    #[Locked]
    public ?string $nivel = null;

    /**
     * Sin valor muestra todas; `true` solo las atendidas y `false` solo las pendientes.
     */
    #[Locked]
    public ?bool $atendidas = null;

    protected string $view = 'filament.pages.alertas';

    protected static string|BackedEnum|null $navigationIcon = 'inv-bell';

    protected static ?string $navigationLabel = 'Alertas';

    protected static ?int $navigationSort = 3;

    protected static ?string $title = 'Alertas';

    protected ?string $subheading = 'Atiende lo importante y conserva el contexto de cada evento.';

    public static function getNavigationBadge(): ?string
    {
        return (string) app(AlertasRepository::class)->pendientes() ?: null;
    }

    public function filtrarNivel(?string $nivel): void
    {
        $this->nivel = NivelAlerta::tryFrom((string) $nivel)?->value;
    }

    public function filtrarAtencion(?bool $atendidas): void
    {
        $this->atendidas = $atendidas;
    }

    public function verCriticasPendientes(): void
    {
        $this->nivel = NivelAlerta::Critica->value;
        $this->atendidas = false;
    }

    public function marcar(string $id, bool $atendida): void
    {
        Gate::authorize('operar-invernadero');

        app(AlertasRepository::class)->marcarAtendida($id, $atendida);

        $this->dispatch('refresh-sidebar');
        $this->dispatch('refresh-topbar');
    }

    protected function insignia(): ?array
    {
        $criticas = $this->criticasPendientes()->count();

        return $criticas === 0
            ? ['icono' => 'shield-check', 'texto' => 'Sin condiciones críticas activas']
            : ['icono' => 'triangle-alert', 'texto' => "Críticas pendientes: {$criticas}", 'tono' => 'alerta'];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $alertas = app(AlertasRepository::class)->todas();
        $pendientes = $alertas->where('atendida', false);
        $disponibles = app(LecturasRepository::class)->sensores()->filter(fn (Sensor $sensor): bool => $sensor->disponible());

        return [
            'alertas' => $alertas,
            'pendientes' => $pendientes->count(),
            'soloInformativas' => $pendientes->every(fn (Alerta $alerta): bool => $alerta->nivel === NivelAlerta::Info),
            'visibles' => $alertas
                ->when($this->nivel, fn (Collection $lista): Collection => $lista->where('nivel', NivelAlerta::from($this->nivel)))
                ->when($this->atendidas !== null, fn (Collection $lista): Collection => $lista->where('atendida', $this->atendidas)),
            'criticasPendientes' => $this->criticasPendientes(),
            'hayLecturas' => $disponibles->isNotEmpty(),
            'todoEnRango' => $disponibles->every(fn (Sensor $sensor): bool => $sensor->estaEnRango()),
            'puedeOperar' => Gate::allows('operar-invernadero'),
            'periodo' => $this->periodo($alertas),
            'ahora' => Reloj::ahora(),
        ];
    }

    /**
     * @param  Collection<int, Alerta>  $alertas
     */
    private function periodo(Collection $alertas): string
    {
        if ($alertas->isEmpty()) {
            return 'Sin eventos registrados';
        }

        $reciente = $alertas->first()->fecha;
        $antigua = $alertas->last()->fecha;

        return $reciente->isSameDay($antigua)
            ? $reciente->translatedFormat('j \d\e F \d\e Y')
            : $antigua->translatedFormat('j M Y').' – '.$reciente->translatedFormat('j M Y');
    }

    /**
     * @return Collection<int, Alerta>
     */
    private function criticasPendientes(): Collection
    {
        return app(AlertasRepository::class)->todas()
            ->where('atendida', false)
            ->where('nivel', NivelAlerta::Critica);
    }
}
