<?php

namespace App\Contracts\Invernadero;

use App\Data\Umbrales;

interface UmbralesRepository
{
    public function actuales(): Umbrales;

    public function recomendados(): Umbrales;

    public function guardar(Umbrales $umbrales): void;
}
