<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum NivelAlerta: string implements HasLabel
{
    case Critica = 'critica';
    case Advertencia = 'advertencia';
    case Info = 'info';

    public function getLabel(): string
    {
        return match ($this) {
            self::Critica => 'Crítica',
            self::Advertencia => 'Advertencia',
            self::Info => 'Info',
        };
    }

    public function icono(): string
    {
        return $this === self::Info ? 'info' : 'triangle-alert';
    }

    public function tono(): string
    {
        return $this === self::Info ? 'neutro' : 'alerta';
    }

    public function descripcion(): string
    {
        return match ($this) {
            self::Critica => 'Requiere atención inmediata.',
            self::Advertencia => 'Revisa las condiciones del cultivo.',
            self::Info => 'Cambios y actividad del sistema.',
        };
    }
}
