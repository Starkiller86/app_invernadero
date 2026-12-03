<?php

namespace Database\Factories\Invernadero;

use App\Models\Invernadero\Alerta;
use App\Models\Invernadero\Sensor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Alerta>
 */
class AlertaFactory extends Factory
{
    protected $model = Alerta::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sensor_id' => Sensor::factory(),
            'grupo_id' => fn (array $datos): int => Sensor::query()->findOrFail($datos['sensor_id'])->grupo_id,
            'tipo' => 'maximo',
            'nivel' => 'alto',
            'valor' => 29.5,
            'limite' => 28,
            'fecha_hora' => now(),
            'atendida' => false,
        ];
    }
}
