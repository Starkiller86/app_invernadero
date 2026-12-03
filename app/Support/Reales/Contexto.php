<?php

namespace App\Support\Reales;

use App\Models\Invernadero\Sensor;
use App\Models\Invernadero\Umbral;
use App\Models\Invernadero\Usuario;
use App\Models\Invernadero\Zona;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

/**
 * Grupo, zona y sensores de la petición actual. Se consultan una sola vez por petición.
 */
final class Contexto
{
    private const string SESION = 'invernadero.zona';

    /**
     * @var Collection<int, Zona>|null
     */
    private ?Collection $zonas = null;

    /**
     * @var Collection<int, Sensor>|null
     */
    private ?Collection $sensores = null;

    /**
     * @var Collection<int, Umbral>|null
     */
    private ?Collection $umbrales = null;

    /**
     * Sin sesión iniciada devuelve 0, que no corresponde a ningún grupo.
     */
    public function grupoId(): int
    {
        $usuario = auth()->user();

        return $usuario instanceof Usuario ? $usuario->grupo_id : 0;
    }

    public function usuarioId(): int
    {
        return (int) auth()->id();
    }

    /**
     * @return Collection<int, Zona>
     */
    public function zonas(): Collection
    {
        return $this->zonas ??= Zona::query()
            ->with(['cultivo', 'grupo'])
            ->where('grupo_id', $this->grupoId())
            ->orderBy('id')
            ->get();
    }

    public function zona(): ?Zona
    {
        return $this->zonas()->firstWhere('id', (int) session(self::SESION)) ?? $this->zonas()->first();
    }

    public function elegirZona(int $id): void
    {
        if ($this->zonas()->contains('id', $id)) {
            session([self::SESION => $id]);
            $this->olvidar();
        }
    }

    /**
     * Sensores activos de la zona, con su magnitud, dispositivo y última lectura.
     *
     * @return Collection<int, Sensor>
     */
    public function sensores(): Collection
    {
        return $this->sensores ??= Sensor::query()
            ->with(['magnitud', 'dispositivo', 'lecturaActual'])
            ->where('grupo_id', $this->grupoId())
            ->where('activo', true)
            ->whereRelation('dispositivo', 'zona_id', $this->zona()?->id)
            ->orderBy('id')
            ->get();
    }

    /**
     * Umbrales del cultivo de la zona.
     *
     * @return Collection<int, Umbral>
     */
    public function umbrales(): Collection
    {
        return $this->umbrales ??= Umbral::query()
            ->with(['magnitud', 'editor', 'creador'])
            ->where('grupo_id', $this->grupoId())
            ->where('cultivo_id', $this->zona()?->cultivo_id)
            ->get();
    }

    public function umbral(string $magnitud): ?Umbral
    {
        return $this->umbrales()->first(fn (Umbral $umbral): bool => $umbral->magnitud?->codigo === $magnitud);
    }

    public function cultivo(): string
    {
        return Str::before($this->zona()?->cultivo?->nombre ?? 'Sin cultivo asignado', ' (');
    }

    public function olvidar(): void
    {
        $this->sensores = null;
        $this->umbrales = null;
    }
}
