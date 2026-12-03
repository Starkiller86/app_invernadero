<?php

namespace App\Data;

final readonly class Zona
{
    public function __construct(
        public string $id,
        public string $nombre,
        public string $invernadero,
        public string $cultivo,
    ) {}
}
