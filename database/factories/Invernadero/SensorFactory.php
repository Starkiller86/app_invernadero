<?php

namespace Database\Factories\Invernadero;

use App\Models\Invernadero\Dispositivo;
use App\Models\Invernadero\Magnitud;
use App\Models\Invernadero\Sensor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sensor>
 */
class SensorFactory extends Factory
{
    protected $model = Sensor::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'dispositivo_id' => Dispositivo::factory(),
            'grupo_id' => fn (array $datos): int => Dispositivo::query()->findOrFail($datos['dispositivo_id'])->grupo_id,
            'magnitud_id' => Magnitud::factory(),
            'codigo' => fake()->unique()->bothify('SENS_####??'),
            'modelo' => 'DHT22',
            'activo' => true,
        ];
    }
}
