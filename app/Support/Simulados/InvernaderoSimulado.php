<?php

namespace App\Support\Simulados;

use App\Contracts\Invernadero\InvernaderoRepository;
use App\Data\Invernadero;

final class InvernaderoSimulado implements InvernaderoRepository
{
    public function actual(): Invernadero
    {
        return new Invernadero('Invernadero – Jitomate', 'Invernadero · 01', 'Jitomate');
    }
}
