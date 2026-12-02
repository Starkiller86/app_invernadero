<?php

namespace App\Providers;

use App\Contracts\Invernadero\ActuadoresRepository;
use App\Contracts\Invernadero\AlertasRepository;
use App\Contracts\Invernadero\DispositivosRepository;
use App\Contracts\Invernadero\EquipoRepository;
use App\Contracts\Invernadero\LecturasRepository;
use App\Contracts\Invernadero\UmbralesRepository;
use App\Support\Simulados\ActuadoresSimulados;
use App\Support\Simulados\AlertasSimuladas;
use App\Support\Simulados\DispositivosSimulados;
use App\Support\Simulados\EquipoSimulado;
use App\Support\Simulados\LecturasSimuladas;
use App\Support\Simulados\UmbralesSimulados;
use Carbon\CarbonImmutable;
use Illuminate\Support\ServiceProvider;

/**
 * Para conectar la base real, sustituir cada clase simulada por su implementación.
 */
class InvernaderoServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        ActuadoresRepository::class => ActuadoresSimulados::class,
        AlertasRepository::class => AlertasSimuladas::class,
        DispositivosRepository::class => DispositivosSimulados::class,
        EquipoRepository::class => EquipoSimulado::class,
        LecturasRepository::class => LecturasSimuladas::class,
        UmbralesRepository::class => UmbralesSimulados::class,
    ];

    /**
     * Escribe los meses abreviados sin punto ("23 oct"), como en el diseño.
     */
    public function boot(): void
    {
        CarbonImmutable::getTranslator()->setMessages('es', [
            'months_short' => ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'],
        ]);
    }
}
