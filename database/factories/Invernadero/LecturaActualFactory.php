<?php

namespace Database\Factories\Invernadero;

use App\Models\Invernadero\LecturaActual;
use App\Models\Invernadero\Sensor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LecturaActual>
 */
class LecturaActualFactory extends Factory
{
    protected $model = LecturaActual::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sensor_id' => Sensor::factory(),
            'grupo_id' => fn (array $datos): int => Sensor::query()->findOrFail($datos['sensor_id'])->grupo_id,
            'valor' => 24,
            'fecha_hora' => now(),
        ];
    }
}
