<?php

namespace Database\Factories\Invernadero;

use App\Models\Invernadero\Dispositivo;
use App\Models\Invernadero\Zona;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Dispositivo>
 */
class DispositivoFactory extends Factory
{
    protected $model = Dispositivo::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'zona_id' => Zona::factory(),
            'grupo_id' => fn (array $dispositivo): int => Zona::query()->findOrFail($dispositivo['zona_id'])->grupo_id,
            'nombre' => 'ESP32 de prueba',
            'mac' => fake()->unique()->macAddress(),
            'intervalo_seg' => 30,
            'estado' => 'activo',
            'ultima_conexion' => now(),
        ];
    }
}
