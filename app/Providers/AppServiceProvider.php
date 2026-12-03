<?php

namespace App\Providers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Impide que `migrate:fresh` y comandos similares borren los datos reales de Supabase.
     */
    public function boot(): void
    {
        DB::prohibitDestructiveCommands(config('database.default') === 'invernadero');
    }
}
