<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Crea la cuenta de demostración, solo fuera de producción.
     */
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        User::query()->updateOrCreate(
            ['email' => 'ana.villalobos@uteq.edu.mx'],
            ['name' => 'Ana Villalobos', 'password' => 'invernadero'],
        );
    }
}
