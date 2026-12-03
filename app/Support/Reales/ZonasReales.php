<?php

namespace App\Support\Reales;

use App\Contracts\Invernadero\ZonasRepository;
use App\Data\Zona;
use App\Models\Invernadero\Zona as ZonaModelo;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

final class ZonasReales implements ZonasRepository
{
    public function __construct(private readonly Contexto $contexto) {}

    public function todas(): Collection
    {
        return $this->contexto->zonas()->toBase()->map($this->convertir(...))->keyBy('id');
    }

    public function activa(): ?Zona
    {
        $zona = $this->contexto->zona();

        return $zona === null ? null : $this->convertir($zona);
    }

    public function elegir(string $id): void
    {
        $this->contexto->elegirZona((int) $id);
    }

    private function convertir(ZonaModelo $zona): Zona
    {
        return new Zona(
            (string) $zona->id,
            $zona->nombre,
            $zona->grupo?->nombre ?? 'Invernadero',
            Str::before($zona->cultivo?->nombre ?? 'Sin cultivo asignado', ' ('),
        );
    }
}
