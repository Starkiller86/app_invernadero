<?php

namespace Database\Factories\Invernadero;

use App\Models\Invernadero\Grupo;
use App\Models\Invernadero\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Usuario>
 */
class UsuarioFactory extends Factory
{
    protected $model = Usuario::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'grupo_id' => Grupo::factory(),
            'nombre' => fake()->name(),
            'correo' => fake()->unique()->safeEmail(),
            'password_hash' => 'contrasena-segura',
            'rol' => 'admin',
            'activo' => true,
        ];
    }
}
