<?php

namespace Database\Factories\Invernadero;

use App\Models\Invernadero\Actuador;
use App\Models\Invernadero\CambioModo;
use App\Models\Invernadero\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CambioModo>
 */
class CambioModoFactory extends Factory
{
    protected $model = CambioModo::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'actuador_id' => Actuador::factory(),
            'grupo_id' => fn (array $datos): int => Actuador::query()->findOrFail($datos['actuador_id'])->grupo_id,
            'usuario_id' => fn (array $datos): Factory => Usuario::factory()->state(['grupo_id' => $datos['grupo_id']]),
            'modo' => 'automatico',
        ];
    }
}
