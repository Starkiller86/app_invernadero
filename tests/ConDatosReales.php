<?php

namespace Tests;

use App\Models\Invernadero\Dispositivo;
use App\Models\Invernadero\Grupo;
use App\Models\Invernadero\Usuario;
use App\Models\Invernadero\Zona;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Activa el modo real sobre una base SQLite en memoria con las tablas de `backend/supabase_0*.sql`.
 */
trait ConDatosReales
{
    protected function activarDatosReales(): void
    {
        config([
            'invernadero.fuente' => 'real',
            'auth.providers.users.model' => Usuario::class,
            'database.connections.invernadero' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
        ]);

        $esquema = Schema::connection('invernadero');

        foreach ($this->tablas() as $nombre => $columnas) {
            $esquema->create($nombre, function (Blueprint $tabla) use ($columnas): void {
                $columnas($tabla);
                $tabla->foreignId('creado_por')->nullable();
                $tabla->dateTime('creado_en')->useCurrent();
                $tabla->foreignId('editado_por')->nullable();
                $tabla->dateTime('editado_en')->nullable();
                $tabla->boolean('eliminado')->default(false);
            });
        }
    }

    /**
     * Inicia sesión en un grupo con una zona y un nodo en línea.
     *
     * @return array{usuario: Usuario, zona: Zona, dispositivo: Dispositivo}
     */
    protected function entrarConZona(string $rol = 'admin'): array
    {
        $grupo = Grupo::factory()->create();
        $zona = Zona::factory()->for($grupo)->create();
        $usuario = Usuario::factory()->for($grupo)->create(['rol' => $rol]);

        $this->actingAs($usuario);

        return [
            'usuario' => $usuario,
            'zona' => $zona,
            'dispositivo' => Dispositivo::factory()->for($zona)->create(),
        ];
    }

    /**
     * @return array<string, callable(Blueprint): void>
     */
    private function tablas(): array
    {
        return [
            'grupo' => function (Blueprint $tabla): void {
                $tabla->id();
                $tabla->string('nombre', 45);
                $tabla->string('descripcion', 200)->nullable();
            },
            'usuario' => function (Blueprint $tabla): void {
                $tabla->id();
                $tabla->foreignId('grupo_id');
                $tabla->string('nombre', 80);
                $tabla->string('correo', 120)->unique();
                $tabla->string('password_hash');
                $tabla->string('rol')->default('visor');
                $tabla->boolean('activo')->default(true);
                $tabla->string('remember_token', 100)->nullable();
            },
            'magnitud' => function (Blueprint $tabla): void {
                $tabla->id();
                $tabla->string('codigo', 30)->unique();
                $tabla->string('nombre', 80);
                $tabla->string('unidad', 16);
                $tabla->decimal('rango_min')->nullable();
                $tabla->decimal('rango_max')->nullable();
            },
            'cultivo' => function (Blueprint $tabla): void {
                $tabla->id();
                $tabla->foreignId('grupo_id');
                $tabla->string('nombre', 80);
            },
            'zona' => function (Blueprint $tabla): void {
                $tabla->id();
                $tabla->foreignId('grupo_id');
                $tabla->foreignId('cultivo_id')->nullable();
                $tabla->string('nombre', 80);
            },
            'dispositivo' => function (Blueprint $tabla): void {
                $tabla->id();
                $tabla->foreignId('grupo_id');
                $tabla->foreignId('zona_id')->nullable();
                $tabla->string('nombre', 80);
                $tabla->string('mac', 17)->unique();
                $tabla->char('api_key_hash', 64)->nullable();
                $tabla->integer('intervalo_seg')->default(30);
                $tabla->string('estado')->default('activo');
                $tabla->dateTime('ultima_conexion')->nullable();
            },
            'sensor' => function (Blueprint $tabla): void {
                $tabla->id();
                $tabla->foreignId('grupo_id');
                $tabla->foreignId('dispositivo_id');
                $tabla->foreignId('magnitud_id');
                $tabla->string('codigo', 30)->unique();
                $tabla->string('modelo', 40)->nullable();
                $tabla->integer('cal_seco')->default(0);
                $tabla->integer('cal_mojado')->default(1023);
                $tabla->boolean('activo')->default(true);
            },
            'actuador' => function (Blueprint $tabla): void {
                $tabla->id();
                $tabla->foreignId('grupo_id');
                $tabla->foreignId('dispositivo_id');
                $tabla->string('tipo');
                $tabla->string('nombre', 80);
                $tabla->string('estado')->default('apagado');
                $tabla->string('modo', 10)->default('manual');
            },
            'lectura' => function (Blueprint $tabla): void {
                $tabla->id();
                $tabla->foreignId('grupo_id');
                $tabla->foreignId('sensor_id');
                $tabla->decimal('valor');
                $tabla->dateTime('fecha_hora');
            },
            'alerta' => function (Blueprint $tabla): void {
                $tabla->id();
                $tabla->foreignId('grupo_id');
                $tabla->foreignId('zona_id')->nullable();
                $tabla->foreignId('sensor_id');
                $tabla->foreignId('atendida_por')->nullable();
                $tabla->string('tipo');
                $tabla->string('nivel')->default('medio');
                $tabla->decimal('valor');
                $tabla->decimal('limite');
                $tabla->string('mensaje', 200)->nullable();
                $tabla->dateTime('fecha_hora');
                $tabla->boolean('atendida')->default(false);
                $tabla->dateTime('atendida_en')->nullable();
            },
            'comando_actuador' => function (Blueprint $tabla): void {
                $tabla->id();
                $tabla->foreignId('grupo_id');
                $tabla->foreignId('usuario_id');
                $tabla->foreignId('actuador_id');
                $tabla->string('accion');
                $tabla->integer('duracion_seg')->nullable();
                $tabla->string('origen')->default('manual');
                $tabla->string('estado')->default('pendiente');
                $tabla->dateTime('confirmado_en')->nullable();
            },
            'cambio_modo' => function (Blueprint $tabla): void {
                $tabla->id();
                $tabla->foreignId('grupo_id');
                $tabla->foreignId('actuador_id');
                $tabla->foreignId('usuario_id');
                $tabla->string('modo', 10);
            },
            'umbral' => function (Blueprint $tabla): void {
                $tabla->foreignId('cultivo_id');
                $tabla->foreignId('magnitud_id');
                $tabla->foreignId('grupo_id');
                $tabla->decimal('minimo');
                $tabla->decimal('maximo');
                $tabla->primary(['cultivo_id', 'magnitud_id']);
            },
            'lectura_actual' => function (Blueprint $tabla): void {
                $tabla->foreignId('sensor_id')->primary();
                $tabla->foreignId('grupo_id');
                $tabla->decimal('valor');
                $tabla->dateTime('fecha_hora');
            },
        ];
    }
}
