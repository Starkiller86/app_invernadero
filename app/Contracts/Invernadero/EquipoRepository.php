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

    /**
     * Indica si los miembros son cuentas de acceso con contraseña.
     */
    public function gestionaCuentas(): bool;

    public function correoDisponible(string $correo, ?string $exceptoId = null): bool;

    public function agregar(string $nombre, string $correo, Rol $rol, ?string $contrasena = null): void;

    /**
     * Sin contraseña conserva la actual.
     */
    public function actualizar(string $id, string $nombre, string $correo, Rol $rol, ?string $contrasena = null): void;

    public function eliminar(string $id): void;
}
