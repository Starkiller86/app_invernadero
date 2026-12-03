<?php

namespace App\Models\Invernadero\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * Convenciones comunes de las tablas de Supabase: conexión, fechas de auditoría y borrado lógico.
 */
trait EsDelInvernadero
{
    public const string CREATED_AT = 'creado_en';

    public const string UPDATED_AT = 'editado_en';

    protected static function bootEsDelInvernadero(): void
    {
        static::addGlobalScope(
            'vigentes',
            fn (Builder $consulta): Builder => $consulta->where($consulta->getModel()->qualifyColumn('eliminado'), false),
        );
    }

    protected function initializeEsDelInvernadero(): void
    {
        $this->setConnection('invernadero');
        $this->mergeCasts([
            'eliminado' => 'boolean',
            'creado_en' => 'immutable_datetime',
            'editado_en' => 'immutable_datetime',
        ]);
    }

    /**
     * Marca el registro como eliminado; las filas nunca se borran.
     */
    public function retirar(?int $usuarioId): void
    {
        $this->forceFill(['eliminado' => true, 'editado_por' => $usuarioId])->save();
    }
}
