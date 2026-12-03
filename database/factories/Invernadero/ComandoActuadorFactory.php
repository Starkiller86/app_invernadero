<?php

namespace Database\Factories\Invernadero;

use App\Models\Invernadero\Actuador;
use App\Models\Invernadero\ComandoActuador;
use App\Models\Invernadero\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ComandoActuador>
 */
class ComandoActuadorFactory extends Factory
{
    protected $model = ComandoActuador::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'actuador_id' => Actuador::factory(),
            'grupo_id' => fn (array $datos): int => Actuador::query()->findOrFail($datos['actuador_id'])->grupo_id,
            'usuario_id' => fn (array $datos): Factory => Usuario::factory()->state(['grupo_id' => $datos['grupo_id']]),
            'accion' => 'encender',
            'origen' => 'manual',
            'estado' => 'pendiente',
        ];
    }
}
