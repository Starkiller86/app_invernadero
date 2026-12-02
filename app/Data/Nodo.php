<?php

namespace App\Data;

use Carbon\CarbonImmutable;

final readonly class Nodo
{
    public function __construct(
        public string $nombre,
        public bool $enLinea,
        public int $segundosDesdeConexion,
        public int $intervaloSegundos,
        public int $senalDbm,
        public int $barrasSenal,
        public string $redWifi,
        public string $firmware,
        public string $direccionLocal,
        public string $topico,
        public CarbonImmutable $ultimaVerificacion,
    ) {}
}
