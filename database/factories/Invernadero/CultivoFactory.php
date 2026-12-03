<?php

namespace Database\Factories\Invernadero;

use App\Models\Invernadero\Cultivo;
use App\Models\Invernadero\Grupo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Cultivo>
 */
class CultivoFactory extends Factory
{
    protected $model = Cultivo::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'grupo_id' => Grupo::factory(),
            'nombre' => 'Jitomate Cherry (Solanum lycopersicum var. cerasiforme)',
        ];
    }
}
