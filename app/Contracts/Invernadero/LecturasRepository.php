<?php

namespace App\Contracts\Invernadero;

use App\Data\Lectura;
use App\Data\Resumen;
use App\Data\Sensor;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Los periodos incluyen las lecturas posteriores a `$desde` y hasta `$hasta`.
 */
interface LecturasRepository
{
    /**
     * @return Collection<string, Sensor>
     */
    public function sensores(): Collection;

    /**
     * Promedios por sensor, con el inicio de cada tramo como clave (`Y-m-d H:i`), en orden ascendente.
     *
     * @param  array<int, string>  $sensores
     * @param  'lectura'|'hora'|'dia'  $agrupar  `lectura` usa tramos de 15 minutos.
     * @return Collection<string, Collection<string, float>>
     */
    public function series(array $sensores, CarbonImmutable $desde, CarbonImmutable $hasta, string $agrupar): Collection;

    public function resumen(Sensor $sensor, CarbonImmutable $desde, CarbonImmutable $hasta): Resumen;

    /**
     * De la lectura más reciente a la más antigua.
     *
     * @param  array<int, string>  $sensores
     * @return LengthAwarePaginator<int, Lectura>
     */
    public function pagina(array $sensores, CarbonImmutable $desde, CarbonImmutable $hasta, int $pagina, int $porPagina): LengthAwarePaginator;

    /**
     * Todas las lecturas del periodo, de la más reciente a la más antigua.
     *
     * @param  array<int, string>  $sensores
     * @return iterable<int, Lectura>
     */
    public function recorrer(array $sensores, CarbonImmutable $desde, CarbonImmutable $hasta): iterable;

    /**
     * Promedio por día, con la fecha `Y-m-d` como clave y `null` en los días sin lecturas.
     *
     * @return Collection<string, float|null>
     */
    public function promediosDiarios(string $sensor, int $dias): Collection;

    /**
     * Primer día con lecturas.
     */
    public function primerDia(): CarbonImmutable;
}
