<?php

namespace Database\Factories\Invernadero;

use App\Models\Invernadero\Magnitud;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Magnitud>
 */
class MagnitudFactory extends Factory
{
    protected $model = Magnitud::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'codigo' => 'TEMP',
            'nombre' => 'Temperatura Ambiente',
            'unidad' => '°C',
            'rango_min' => 0,
            'rango_max' => 50,
        ];
    }

    public function humedadSuelo(): static
    {
        return $this->state(['codigo' => 'HUM_SUELO', 'nombre' => 'Humedad del Sustrato', 'unidad' => '%', 'rango_max' => 100]);
    }
}
