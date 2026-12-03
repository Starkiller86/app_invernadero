<?php

namespace App\Support\Reales;

use App\Contracts\Invernadero\EquipoRepository;
use App\Data\Miembro;
use App\Enums\Rol;
use App\Models\Invernadero\Usuario;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

final class EquipoReal implements EquipoRepository
{
    /**
     * @var Collection<string, Miembro>|null
     */
    private ?Collection $miembros = null;

    public function __construct(private readonly Contexto $contexto) {}

    public function miembros(): Collection
    {
        return $this->miembros ??= $this->consulta()
            ->where('activo', true)
            ->orderBy('id')
            ->get()
            ->toBase()
            ->map(fn (Usuario $usuario): Miembro => new Miembro(
                (string) $usuario->id,
                $usuario->nombre,
                $usuario->correo,
                $usuario->rolInvernadero(),
            ))
            ->keyBy('id');
    }

    public function gestionaCuentas(): bool
    {
        return true;
    }

    /**
     * El correo es único en toda la base, también entre cuentas eliminadas.
     */
    public function correoDisponible(string $correo, ?string $exceptoId = null): bool
    {
        return Usuario::query()
            ->withoutGlobalScopes()
            ->whereRaw('lower(correo) = ?', [Str::lower($correo)])
            ->when($exceptoId !== null, fn (Builder $consulta): Builder => $consulta->whereKeyNot((int) $exceptoId))
            ->doesntExist();
    }

    public function agregar(string $nombre, string $correo, Rol $rol, ?string $contrasena = null): void
    {
        Usuario::query()->create([
            'grupo_id' => $this->contexto->grupoId(),
            'nombre' => $nombre,
            'correo' => $correo,
            // Sin contraseña indicada, la cuenta queda sin acceso hasta que se le asigne una.
            'password_hash' => $contrasena ?? Str::password(40),
            'rol' => $rol->paraBase(),
            'activo' => true,
            'creado_por' => $this->contexto->usuarioId(),
        ]);

        $this->miembros = null;
    }

    public function actualizar(string $id, string $nombre, string $correo, Rol $rol, ?string $contrasena = null): void
    {
        $this->consulta()->find((int) $id)?->update([
            'nombre' => $nombre,
            'correo' => $correo,
            'rol' => $rol->paraBase(),
            'editado_por' => $this->contexto->usuarioId(),
            ...($contrasena === null ? [] : ['password_hash' => $contrasena]),
        ]);

        $this->miembros = null;
    }

    public function eliminar(string $id): void
    {
        if ((int) $id !== $this->contexto->usuarioId()) {
            $this->consulta()->find((int) $id)?->retirar($this->contexto->usuarioId());
        }

        $this->miembros = null;
    }

    /**
     * @return Builder<Usuario>
     */
    private function consulta(): Builder
    {
        return Usuario::query()->where('grupo_id', $this->contexto->grupoId());
    }
}
