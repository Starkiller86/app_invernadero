<?php

namespace App\Contracts\Invernadero;

use App\Data\Miembro;
use App\Enums\Rol;
use Illuminate\Support\Collection;

interface EquipoRepository
{
    /**
     * @return Collection<string, Miembro>
     */
    public function miembros(): Collection;

    public function agregar(string $nombre, string $correo, Rol $rol): void;

    public function actualizar(string $id, string $nombre, string $correo, Rol $rol): void;

    public function eliminar(string $id): void;
}
