<?php

namespace App\Contracts\Invernadero;

use App\Data\Nodo;

interface DispositivosRepository
{
    public function nodo(): Nodo;

    public function comprobarConexion(): bool;
}
