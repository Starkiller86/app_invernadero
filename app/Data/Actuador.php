<?php

namespace App\Data;

use App\Enums\ModoActuador;

final readonly class Actuador
{
    public function __construct(
        public string $clave,
        public string $nombre,
        public string $tipo,
        public string $icono,
        public ModoActuador $modo,
        public bool $encendido,
        public string $estado,
        public string $lectura,
        public string $nota,
        public string $reglaTitulo,
        public string $reglaDetalle,
        public bool $conectado = true,
        public bool $enviando = false,
    ) {}
}
