<?php

namespace App\Data;

use Carbon\CarbonImmutable;

/**
 * Un límite nulo todavía no está configurado para el cultivo.
 */
final readonly class Umbrales
{
    public function __construct(
        public ?float $temperaturaMinima,
        public ?float $temperaturaMaxima,
        public ?float $humedadMinima,
        public ?float $humedadMaxima,
        public ?float $luzMinima,
        public ?string $autor = null,
        public ?CarbonImmutable $fecha = null,
        public ?float $luzMaxima = null,
        public ?float $humedadAireMinima = null,
        public ?float $humedadAireMaxima = null,
        public ?float $co2Minimo = null,
        public ?float $co2Maximo = null,
    ) {}
}
