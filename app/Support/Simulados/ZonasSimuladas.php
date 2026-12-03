<?php

namespace App\Support\Simulados;

use App\Contracts\Invernadero\ZonasRepository;
use App\Data\Zona;
use Illuminate\Support\Collection;

final class ZonasSimuladas implements ZonasRepository
{
    public function todas(): Collection
    {
        return collect(['01' => $this->activa()]);
    }

    public function activa(): Zona
    {
        return new Zona('01', 'Invernadero · 01', 'Invernadero – Jitomate', 'Jitomate');
    }

    public function elegir(string $id): void
    {
        // Solo hay una zona simulada.
    }
}
