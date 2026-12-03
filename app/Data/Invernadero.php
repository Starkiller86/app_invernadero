<?php

namespace App\Data;

final readonly class Invernadero
{
    /**
     * `cultivo` es nulo si todavía no se ha asignado ninguno.
     */
    public function __construct(
        public string $nombre,
        public string $etiqueta,
        public ?string $cultivo,
    ) {}
}
