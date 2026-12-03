<?php

namespace App\Contracts\Invernadero;

use App\Data\Zona;
use Illuminate\Support\Collection;

interface ZonasRepository
{
    /**
     * @return Collection<string, Zona>
     */
    public function todas(): Collection;

    /**
     * Zona que se está consultando, o `null` si no hay ninguna registrada.
     */
    public function activa(): ?Zona;

    public function elegir(string $id): void;
}
