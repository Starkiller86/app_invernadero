<?php

namespace App\Data;

use App\Enums\Rol;
use Illuminate\Support\Str;

final readonly class Miembro
{
    public function __construct(
        public string $id,
        public string $nombre,
        public string $correo,
        public Rol $rol,
    ) {}

    public static function iniciales(string $nombre): string
    {
        return Str::of($nombre)
            ->explode(' ')
            ->filter()
            ->take(2)
            ->map(fn (string $palabra): string => Str::upper(Str::substr($palabra, 0, 1)))
            ->implode('');
    }
}
