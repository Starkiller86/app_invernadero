<?php

namespace App\Data;

use App\Enums\NivelAlerta;
use Carbon\CarbonImmutable;

final readonly class Alerta
{
    public function __construct(
        public string $id,
        public NivelAlerta $nivel,
        public string $titulo,
        public string $detalle,
        public CarbonImmutable $fecha,
        public bool $atendida,
    ) {}
}
