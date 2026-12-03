<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * Hora del invernadero: la actual con datos reales y una fija con los simulados.
 */
final class Reloj
{
    public static function ahora(): CarbonImmutable
    {
        return config('invernadero.fuente') === 'real'
            ? CarbonImmutable::now()
            : CarbonImmutable::create(2026, 10, 23, 12);
    }

    public static function relativa(CarbonImmutable $fecha): string
    {
        return self::dia($fecha)." · {$fecha->format('H:i')} h";
    }

    /**
     * Tiempo transcurrido en la unidad más legible: "5 s", "3 min", "2 h" o "4 d".
     */
    public static function transcurrido(int $segundos): string
    {
        return match (true) {
            $segundos < 60 => "{$segundos} s",
            $segundos < 3600 => intdiv($segundos, 60).' min',
            $segundos < 86400 => intdiv($segundos, 3600).' h',
            default => intdiv($segundos, 86400).' d',
        };
    }

    private static function dia(CarbonImmutable $fecha): string
    {
        return match (true) {
            $fecha->isSameDay(self::ahora()) => 'Hoy',
            $fecha->isSameDay(self::ahora()->subDay()) => 'Ayer',
            default => $fecha->translatedFormat('j M'),
        };
    }
}
