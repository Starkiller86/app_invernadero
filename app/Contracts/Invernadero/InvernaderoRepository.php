<?php

namespace App\Contracts\Invernadero;

use App\Data\Invernadero;

interface InvernaderoRepository
{
    /**
     * Invernadero del usuario, o `null` si no hay ninguno registrado.
     */
    public function actual(): ?Invernadero;
}
