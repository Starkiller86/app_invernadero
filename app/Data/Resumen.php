<?php

namespace App\Data;

/**
 * Resumen de un sensor en un periodo. Sin lecturas, el total es cero y el resto queda vacío.
 */
final readonly class Resumen
{
    public function __construct(
        public ?Lectura $minima,
        public ?Lectura $maxima,
        public ?float $promedio,
        public int $total,
        public int $enRango,
    ) {}

    public function porcentajeEnRango(): int
    {
        return (int) round(100 * $this->enRango / max($this->total, 1));
    }
}
