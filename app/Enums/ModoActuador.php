<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum ModoActuador: string implements HasLabel
{
    case Manual = 'manual';
    case Automatico = 'automatico';

    public function getLabel(): string
    {
        return match ($this) {
            self::Manual => 'Manual',
            self::Automatico => 'Automático',
        };
    }
}
