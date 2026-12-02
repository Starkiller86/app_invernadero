<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum Rol: string implements HasLabel
{
    case Administrador = 'administrador';
    case Operador = 'operador';
    case SoloLectura = 'solo_lectura';

    public function getLabel(): string
    {
        return match ($this) {
            self::Administrador => 'Administrador',
            self::Operador => 'Operador',
            self::SoloLectura => 'Solo lectura',
        };
    }

    public function icono(): string
    {
        return match ($this) {
            self::Administrador => 'shield-check',
            self::Operador => 'sliders-horizontal',
            self::SoloLectura => 'eye',
        };
    }

    public function descripcion(): string
    {
        return match ($this) {
            self::Administrador => 'Gestiona usuarios, umbrales, dispositivos y todos los controles.',
            self::Operador => 'Consulta lecturas, atiende alertas y controla los actuadores.',
            self::SoloLectura => 'Consulta el Dashboard, las gráficas y el historial, sin modificar datos.',
        };
    }
}
