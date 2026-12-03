<?php

namespace Database\Factories\Invernadero;

use App\Models\Invernadero\Grupo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Grupo>
 */
class GrupoFactory extends Factory
{
    protected $model = Grupo::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombre' => 'Invernadero '.fake()->unique()->numberBetween(1, 9999),
        ];
    }
}
