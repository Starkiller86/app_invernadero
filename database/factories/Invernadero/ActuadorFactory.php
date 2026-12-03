<?php

namespace Database\Factories\Invernadero;

use App\Models\Invernadero\Actuador;
use App\Models\Invernadero\Dispositivo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Actuador>
 */
class ActuadorFactory extends Factory
{
    protected $model = Actuador::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'dispositivo_id' => Dispositivo::factory(),
            'grupo_id' => fn (array $datos): int => Dispositivo::query()->findOrFail($datos['dispositivo_id'])->grupo_id,
            'tipo' => 'bomba',
            'nombre' => 'Bomba de prueba',
            'estado' => 'apagado',
            'modo' => 'manual',
        ];
    }
}
