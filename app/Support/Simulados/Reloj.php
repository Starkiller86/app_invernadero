<?php

namespace App\Support\Simulados;

use Carbon\CarbonImmutable;

/**
 * Hora fija de los datos simulados. Al conectar la base real, devolver `CarbonImmutable::now()`.
 */
final class Reloj
{
    public static function ahora(): CarbonImmutable
    {
        return CarbonImmutable::create(2026, 10, 23, 12);
    }

    public static function relativa(CarbonImmutable $fecha): string
    {
        $dia = match (true) {
            $fecha->isSameDay(self::ahora()) => 'Hoy',
            $fecha->isSameDay(self::ahora()->subDay()) => 'Ayer',
            default => $fecha->translatedFormat('j M'),
        };

        return "{$dia} · {$fecha->format('H:i')} h";
    }
}
