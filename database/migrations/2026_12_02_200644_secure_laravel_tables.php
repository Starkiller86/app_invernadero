<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const array TABLAS = [
        'migrations', 'users', 'password_reset_tokens', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs',
    ];

    /**
     * Supabase publica el esquema `public` en su API: sin esto, la clave pública leería las sesiones.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $roles = DB::table('pg_roles')->whereIn('rolname', ['anon', 'authenticated'])->pluck('rolname');

        foreach (self::TABLAS as $tabla) {
            DB::statement("alter table {$tabla} enable row level security");

            foreach ($roles as $rol) {
                DB::statement("revoke all on table {$tabla} from {$rol}");
            }
        }
    }
};
