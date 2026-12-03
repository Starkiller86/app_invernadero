<?php

namespace App\Data;

use Carbon\CarbonImmutable;

/**
 * Los datos que el ESP32 no informa quedan en nulo.
 */
final readonly class Nodo
{
    public function __construct(
        public string $nombre,
        public bool $enLinea,
        public ?int $segundosDesdeConexion,
        public int $intervaloSegundos,
        public ?int $senalDbm = null,
        public int $barrasSenal = 0,
        public ?string $redWifi = null,
        public ?string $firmware = null,
        public ?string $direccionLocal = null,
        public ?string $topico = null,
        public ?CarbonImmutable $ultimaVerificacion = null,
        public string $protocolo = 'MQTT',
        public ?string $mac = null,
        public ?string $estado = null,
    ) {}
}
