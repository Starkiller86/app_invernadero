<?php

namespace Database\Factories\Invernadero;

use App\Models\Invernadero\Cultivo;
use App\Models\Invernadero\Magnitud;
use App\Models\Invernadero\Umbral;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Umbral>
 */
class UmbralFactory extends Factory
{
    protected $model = Umbral::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'cultivo_id' => Cultivo::factory(),
            'magnitud_id' => Magnitud::factory(),
            'grupo_id' => fn (array $umbral): int => Cultivo::query()->findOrFail($umbral['cultivo_id'])->grupo_id,
            'minimo' => 18,
            'maximo' => 28,
        ];
    }
}
