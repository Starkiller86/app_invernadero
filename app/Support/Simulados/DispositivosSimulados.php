<?php

namespace App\Support\Simulados;

use App\Contracts\Invernadero\DispositivosRepository;
use App\Data\Nodo;
use App\Support\Reloj;
use Illuminate\Support\Collection;

final class DispositivosSimulados implements DispositivosRepository
{
    public function nodos(): Collection
    {
        return collect([$this->nodo()]);
    }

    public function nodo(): Nodo
    {
        return new Nodo(
            nombre: 'ESP32-01',
            enLinea: true,
            segundosDesdeConexion: 5,
            intervaloSegundos: 5,
            senalDbm: -58,
            barrasSenal: 4,
            redWifi: 'UTEQ_Invernadero',
            firmware: 'v2.4.1',
            direccionLocal: '192.168.1.32',
            topico: 'uteq/invernadero/lecturas',
            ultimaVerificacion: Reloj::ahora(),
        );
    }

    public function comprobarConexion(): bool
    {
        return $this->nodo()->enLinea;
    }

    public function servidorDisponible(): ?bool
    {
        return null;
    }
}
