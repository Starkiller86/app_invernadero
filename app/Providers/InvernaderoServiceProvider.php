<?php

namespace App\Providers;

use App\Contracts\Invernadero\ActuadoresRepository;
use App\Contracts\Invernadero\AlertasRepository;
use App\Contracts\Invernadero\DispositivosRepository;
use App\Contracts\Invernadero\EquipoRepository;
use App\Contracts\Invernadero\InvernaderoRepository;
use App\Contracts\Invernadero\LecturasRepository;
use App\Contracts\Invernadero\TieneRol;
use App\Contracts\Invernadero\UmbralesRepository;
use App\Enums\Rol;
use App\Support\Reales\ActuadoresReales;
use App\Support\Reales\AlertasReales;
use App\Support\Reales\Contexto;
use App\Support\Reales\DispositivosReales;
use App\Support\Reales\EquipoReal;
use App\Support\Reales\InvernaderoReal;
use App\Support\Reales\LecturasReales;
use App\Support\Reales\UmbralesReales;
use App\Support\Simulados\ActuadoresSimulados;
use App\Support\Simulados\AlertasSimuladas;
use App\Support\Simulados\DispositivosSimulados;
use App\Support\Simulados\EquipoSimulado;
use App\Support\Simulados\InvernaderoSimulado;
use App\Support\Simulados\LecturasSimuladas;
use App\Support\Simulados\UmbralesSimulados;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/**
 * `INVERNADERO_FUENTE` elige entre la base real y los datos simulados.
 */
class InvernaderoServiceProvider extends ServiceProvider
{
    /**
     * Contrato => implementación real y simulada.
     */
    private const array IMPLEMENTACIONES = [
        ActuadoresRepository::class => [ActuadoresReales::class, ActuadoresSimulados::class],
        AlertasRepository::class => [AlertasReales::class, AlertasSimuladas::class],
        DispositivosRepository::class => [DispositivosReales::class, DispositivosSimulados::class],
        EquipoRepository::class => [EquipoReal::class, EquipoSimulado::class],
        InvernaderoRepository::class => [InvernaderoReal::class, InvernaderoSimulado::class],
        LecturasRepository::class => [LecturasReales::class, LecturasSimuladas::class],
        UmbralesRepository::class => [UmbralesReales::class, UmbralesSimulados::class],
    ];

    /**
     * Cada implementación se comparte durante una petición para no repetir consultas a Supabase.
     */
    public function register(): void
    {
        $this->app->scoped(Contexto::class);

        foreach (self::IMPLEMENTACIONES as $contrato => [$real, $simulada]) {
            $this->app->scoped(
                $contrato,
                fn (Application $app): object => $app->make(config('invernadero.fuente') === 'real' ? $real : $simulada),
            );
        }
    }

    public function boot(): void
    {
        Gate::define('operar-invernadero', fn (TieneRol $usuario): bool => $usuario->rolInvernadero() !== Rol::SoloLectura);
        Gate::define('administrar-usuarios', fn (TieneRol $usuario): bool => $usuario->rolInvernadero() === Rol::Administrador);

        // Escribe los meses abreviados sin punto ("23 oct"), como en el diseño.
        CarbonImmutable::getTranslator()->setMessages('es', [
            'months_short' => ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'],
        ]);
    }
}
