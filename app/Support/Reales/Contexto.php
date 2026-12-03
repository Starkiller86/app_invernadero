<?php

namespace App\Support\Reales;

use App\Models\Invernadero\Cultivo;
use App\Models\Invernadero\Grupo;
use App\Models\Invernadero\Sensor;
use App\Models\Invernadero\Umbral;
use App\Models\Invernadero\Usuario;
use App\Models\Invernadero\Zona;
use Illuminate\Support\Collection;

/**
 * Grupo, cultivo y sensores de la petición actual. Se consultan una sola vez por petición.
 */
final class Contexto
{
    /**
     * @var Collection<int, Cultivo>|null
     */
    private ?Collection $cultivos = null;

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

    public function grupo(): ?Grupo
    {
        $usuario = auth()->user();

        return $usuario instanceof Usuario ? $usuario->grupo : null;
    }

    /**
     * Cultivos sembrados en el invernadero. Las zonas de la base solo indican qué cultivo hay.
     *
     * @return Collection<int, Cultivo>
     */
    public function cultivos(): Collection
    {
        return $this->cultivos ??= Zona::query()
            ->with('cultivo')
            ->where('grupo_id', $this->grupoId())
            ->orderBy('id')
            ->get()
            ->pluck('cultivo')
            ->filter()
            ->unique('id')
            ->values();
    }

    public function cultivo(): ?Cultivo
    {
        return $this->cultivos()->first();
    }

    /**
     * Sensores activos del invernadero, con su magnitud, dispositivo y última lectura.
     *
     * @return Collection<int, Sensor>
     */
    public function sensores(): Collection
    {
        return $this->sensores ??= Sensor::query()
            ->with(['magnitud', 'dispositivo', 'lecturaActual'])
            ->where('grupo_id', $this->grupoId())
            ->where('activo', true)
            ->has('dispositivo')
            ->orderBy('id')
            ->get();
    }

    /**
     * Umbrales del cultivo del invernadero.
     *
     * @return Collection<int, Umbral>
     */
    public function umbrales(): Collection
    {
        return $this->umbrales ??= Umbral::query()
            ->with(['magnitud', 'editor', 'creador'])
            ->where('grupo_id', $this->grupoId())
            ->where('cultivo_id', $this->cultivo()?->id)
            ->get();
    }

    public function umbral(string $magnitud): ?Umbral
    {
        return $this->umbrales()->first(fn (Umbral $umbral): bool => $umbral->magnitud?->codigo === $magnitud);
    }

    public function olvidar(): void
    {
        $this->sensores = null;
        $this->umbrales = null;
    }
}
