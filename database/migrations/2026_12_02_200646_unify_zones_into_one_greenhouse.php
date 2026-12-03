<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabla => nombre anterior => nombre nuevo.
     */
    private const array NOMBRES = [
        'dispositivo' => [
            'ESP32 - Nodo Zona Norte' => 'ESP32 - Nodo 1',
            'ESP32 - Nodo Zona Sur' => 'ESP32 - Nodo 2',
        ],
        'actuador' => [
            'Bomba de Riego por Goteo Zona Norte' => 'Bomba de Riego por Goteo',
            'Extractor de Aire Caliente Norte' => 'Extractor de Aire Caliente',
            'Bomba de Fertirriego Zona Sur' => 'Bomba de Fertirriego',
            'Ventilador de Recirculación Sur' => 'Ventilador de Recirculación',
        ],
    ];

    /**
     * Cada grupo conserva una sola zona, que representa todo el invernadero. Las demás se marcan
     * como eliminadas y ninguna fila se borra. Solo aplica a la base del invernadero.
     */
    public function up(): void
    {
        if (! Schema::hasTable('zona')) {
            return;
        }

        $zonas = DB::table('zona')->where('eliminado', false)->orderBy('id')->get()->groupBy('grupo_id');

        foreach ($zonas as $zonasDelGrupo) {
            $principal = $zonasDelGrupo->first()->id;
            $sobrantes = $zonasDelGrupo->skip(1)->pluck('id');

            foreach (['dispositivo', 'alerta'] as $tabla) {
                DB::table($tabla)->whereIn('zona_id', $sobrantes)->update(['zona_id' => $principal, 'editado_en' => now()]);
            }

            DB::table('zona')->whereIn('id', $sobrantes)->update(['eliminado' => true, 'editado_en' => now()]);
            DB::table('zona')->where('id', $principal)->update(['nombre' => 'Invernadero', 'editado_en' => now()]);
        }

        foreach (self::NOMBRES as $tabla => $nombres) {
            foreach ($nombres as $anterior => $nuevo) {
                DB::table($tabla)->where('nombre', $anterior)->update(['nombre' => $nuevo, 'editado_en' => now()]);
            }
        }
    }
};
