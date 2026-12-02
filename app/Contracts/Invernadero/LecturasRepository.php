<?php

namespace App\Contracts\Invernadero;

use App\Data\Lectura;
use App\Data\Sensor;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

interface LecturasRepository
{
    /**
     * @return Collection<string, Sensor>
     */
    public function sensores(): Collection;

    /**
     * Lecturas posteriores a `$desde` y hasta `$hasta` inclusive, de la más antigua a la más reciente.
     *
     * @return Collection<int, Lectura>
     */
    public function lecturas(string $sensor, CarbonImmutable $desde, CarbonImmutable $hasta): Collection;

    /**
     * Promedio por día, con la fecha `Y-m-d` como clave.
     *
     * @return Collection<string, float>
     */
    public function promediosDiarios(string $sensor, int $dias): Collection;
}
