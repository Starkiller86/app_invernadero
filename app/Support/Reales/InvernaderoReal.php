<?php

namespace App\Support\Reales;

use App\Contracts\Invernadero\InvernaderoRepository;
use App\Data\Invernadero;
use Illuminate\Support\Str;

final class InvernaderoReal implements InvernaderoRepository
{
    public function __construct(private readonly Contexto $contexto) {}

    public function actual(): ?Invernadero
    {
        $grupo = $this->contexto->grupo();
        $cultivo = $this->contexto->cultivo();

        return $grupo === null ? null : new Invernadero(
            $grupo->nombre,
            $grupo->nombre,
            $cultivo === null ? null : Str::before($cultivo->nombre, ' ('),
        );
    }
}
