<?php

namespace App\Contracts\Invernadero;

use App\Data\Alerta;
use Illuminate\Support\Collection;

interface AlertasRepository
{
    /**
     * De la más reciente a la más antigua.
     *
     * @return Collection<int, Alerta>
     */
    public function todas(): Collection;

    public function pendientes(): int;

    public function marcarAtendida(string $id, bool $atendida): void;
}
