<?php

namespace App\Data;

use Carbon\CarbonImmutable;

final readonly class Lectura
{
    public function __construct(
        public string $sensor,
        public CarbonImmutable $fecha,
        public float $valor,
    ) {}
}
