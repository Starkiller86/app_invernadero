<?php

namespace App\Contracts\Invernadero;

use App\Enums\Rol;

interface TieneRol
{
    public function rolInvernadero(): Rol;
}
