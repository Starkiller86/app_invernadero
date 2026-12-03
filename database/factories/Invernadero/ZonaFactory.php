<?php

namespace Database\Factories\Invernadero;

use App\Models\Invernadero\Cultivo;
use App\Models\Invernadero\Grupo;
use App\Models\Invernadero\Zona;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Zona>
 */
class ZonaFactory extends Factory
{
    protected $model = Zona::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'grupo_id' => Grupo::factory(),
            'cultivo_id' => fn (array $zona): Factory => Cultivo::factory()->state(['grupo_id' => $zona['grupo_id']]),
            'nombre' => 'Zona '.fake()->unique()->numberBetween(1, 9999),
        ];
    }
}
