<?php

namespace App\Models\Invernadero;

use App\Models\Invernadero\Concerns\EsDelInvernadero;
use Database\Factories\Invernadero\CultivoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['grupo_id', 'nombre', 'creado_por', 'editado_por'])]
class Cultivo extends Model
{
    /** @use HasFactory<CultivoFactory> */
    use EsDelInvernadero, HasFactory;

    protected $table = 'cultivo';

    /**
     * @return BelongsTo<Grupo, $this>
     */
    public function grupo(): BelongsTo
    {
        return $this->belongsTo(Grupo::class, 'grupo_id');
    }

    /**
     * @return HasMany<Zona, $this>
     */
    public function zonas(): HasMany
    {
        return $this->hasMany(Zona::class, 'cultivo_id');
    }

    /**
     * @return HasMany<Umbral, $this>
     */
    public function umbrales(): HasMany
    {
        return $this->hasMany(Umbral::class, 'cultivo_id');
    }
}
