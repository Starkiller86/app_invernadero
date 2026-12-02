<?php

namespace App\Contracts\Invernadero;

use App\Data\AccionActuador;
use App\Data\Actuador;
use App\Enums\ModoActuador;
use Illuminate\Support\Collection;

interface ActuadoresRepository
{
    /**
     * @return Collection<string, Actuador>
     */
    public function todos(): Collection;

    public function cambiarModo(string $clave, ModoActuador $modo, string $usuario): void;

    /**
     * Devuelve `false` si el actuador no existe o no está en modo manual.
     */
    public function cambiarEncendido(string $clave, bool $encendido, string $usuario): bool;

    /**
     * De la más reciente a la más antigua.
     *
     * @return Collection<int, AccionActuador>
     */
    public function historial(int $limite): Collection;
}
