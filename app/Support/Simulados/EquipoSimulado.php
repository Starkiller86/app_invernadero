<?php

namespace App\Support\Simulados;

use App\Contracts\Invernadero\EquipoRepository;
use App\Data\Miembro;
use App\Enums\Rol;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

final class EquipoSimulado implements EquipoRepository
{
    private const string SESION = 'invernadero.equipo';

    private const array INICIAL = [
        'ana' => ['Ana Villalobos', 'ana.villalobos@uteq.edu.mx', 'administrador'],
        'luis' => ['Luis Mendoza', 'luis.mendoza@uteq.edu.mx', 'operador'],
        'sofia' => ['Sofía López', 'sofia.lopez@uteq.edu.mx', 'solo_lectura'],
        'diego' => ['Diego Ramírez', 'diego.ramirez@uteq.edu.mx', 'operador'],
    ];

    public function miembros(): Collection
    {
        return collect($this->datos())->map(
            fn (array $miembro, string $id): Miembro => new Miembro($id, $miembro[0], $miembro[1], Rol::from($miembro[2])),
        );
    }

    public function gestionaCuentas(): bool
    {
        return false;
    }

    public function correoDisponible(string $correo, ?string $exceptoId = null): bool
    {
        return $this->miembros()
            ->except($exceptoId === null ? [] : [$exceptoId])
            ->doesntContain(fn (Miembro $miembro): bool => Str::lower($miembro->correo) === Str::lower($correo));
    }

    public function agregar(string $nombre, string $correo, Rol $rol, ?string $contrasena = null): void
    {
        $this->guardar([...$this->datos(), (string) Str::ulid() => [$nombre, $correo, $rol->value]]);
    }

    public function actualizar(string $id, string $nombre, string $correo, Rol $rol, ?string $contrasena = null): void
    {
        $datos = $this->datos();

        if (array_key_exists($id, $datos)) {
            $this->guardar([...$datos, $id => [$nombre, $correo, $rol->value]]);
        }
    }

    public function eliminar(string $id): void
    {
        $datos = $this->datos();
        unset($datos[$id]);

        $this->guardar($datos);
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    private function datos(): array
    {
        return session(self::SESION, self::INICIAL);
    }

    /**
     * @param  array<string, array{0: string, 1: string, 2: string}>  $datos
     */
    private function guardar(array $datos): void
    {
        session([self::SESION => $datos]);
    }
}
