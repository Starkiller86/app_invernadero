<?php

namespace App\Models\Invernadero;

use App\Models\Invernadero\Concerns\EsDelInvernadero;
use Database\Factories\Invernadero\ZonaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['grupo_id', 'cultivo_id', 'nombre', 'creado_por', 'editado_por'])]
class Zona extends Model
{
    /** @use HasFactory<ZonaFactory> */
    use EsDelInvernadero, HasFactory;

    protected $table = 'zona';

    /**
     * @return BelongsTo<Grupo, $this>
     */
    public function grupo(): BelongsTo
    {
        return $this->belongsTo(Grupo::class, 'grupo_id');
    }

    /**
     * @return BelongsTo<Cultivo, $this>
     */
    public function cultivo(): BelongsTo
    {
        return $this->belongsTo(Cultivo::class, 'cultivo_id');
    }

    /**
     * @return HasMany<Dispositivo, $this>
     */
    public function dispositivos(): HasMany
    {
        return $this->hasMany(Dispositivo::class, 'zona_id');
    }
}
