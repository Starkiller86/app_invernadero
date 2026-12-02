<?php

namespace App\Data;

use Carbon\CarbonImmutable;

final readonly class Umbrales
{
    public function __construct(
        public float $temperaturaMinima,
        public float $temperaturaMaxima,
        public float $humedadMinima,
        public float $humedadMaxima,
        public float $luzMinima,
        public ?string $autor = null,
        public ?CarbonImmutable $fecha = null,
    ) {}
}
