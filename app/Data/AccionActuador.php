<?php

namespace App\Data;

use Carbon\CarbonImmutable;

final readonly class AccionActuador
{
    public function __construct(
        public CarbonImmutable $fecha,
        public string $actuador,
        public string $accion,
        public string $origen,
    ) {}
}
