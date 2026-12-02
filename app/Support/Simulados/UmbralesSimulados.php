<?php

namespace App\Support\Simulados;

use App\Contracts\Invernadero\UmbralesRepository;
use App\Data\Umbrales;
use Carbon\CarbonImmutable;

final class UmbralesSimulados implements UmbralesRepository
{
    private const string SESION = 'invernadero.umbrales';

    public function actuales(): Umbrales
    {
        $guardados = session(self::SESION);

        if ($guardados === null) {
            return new Umbrales(21, 27, 40, 70, 15000, 'Ana Villalobos', Reloj::ahora()->subDay()->setTime(17, 20));
        }

        $guardados['fecha'] = CarbonImmutable::parse($guardados['fecha']);

        return new Umbrales(...$guardados);
    }

    public function recomendados(): Umbrales
    {
        return new Umbrales(21, 27, 40, 70, 15000);
    }

    public function guardar(Umbrales $umbrales): void
    {
        session([self::SESION => [
            ...get_object_vars($umbrales),
            'fecha' => ($umbrales->fecha ?? Reloj::ahora())->toDateTimeString(),
        ]]);
    }
}
