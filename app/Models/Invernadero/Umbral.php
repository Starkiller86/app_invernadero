<?php

namespace App\Models\Invernadero;

use App\Models\Invernadero\Concerns\EsDelInvernadero;
use Database\Factories\Invernadero\UmbralFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Su clave es (cultivo_id, magnitud_id): para modificar un umbral existente, usar `upsert()`.
 */
#[Fillable(['cultivo_id', 'magnitud_id', 'grupo_id', 'minimo', 'maximo', 'creado_por', 'editado_por', 'eliminado'])]
class Umbral extends Model
{
    /** @use HasFactory<UmbralFactory> */
    use EsDelInvernadero, HasFactory;

    protected $table = 'umbral';

    public $incrementing = false;

    protected $primaryKey = null;

    /**
     * @return BelongsTo<Cultivo, $this>
     */
    public function cultivo(): BelongsTo
    {
        return $this->belongsTo(Cultivo::class, 'cultivo_id');
    }

    /**
     * @return BelongsTo<Magnitud, $this>
     */
    public function magnitud(): BelongsTo
    {
        return $this->belongsTo(Magnitud::class, 'magnitud_id');
    }

    /**
     * @return BelongsTo<Usuario, $this>
     */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'editado_por');
    }

    /**
     * @return BelongsTo<Usuario, $this>
     */
    public function creador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'creado_por');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'minimo' => 'float',
            'maximo' => 'float',
        ];
    }
}
