<?php

namespace App\Models\Invernadero;

use App\Models\Invernadero\Concerns\EsDelInvernadero;
use Database\Factories\Invernadero\GrupoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nombre', 'descripcion', 'creado_por', 'editado_por'])]
class Grupo extends Model
{
    /** @use HasFactory<GrupoFactory> */
    use EsDelInvernadero, HasFactory;

    protected $table = 'grupo';

    /**
     * @return HasMany<Usuario, $this>
     */
    public function usuarios(): HasMany
    {
        return $this->hasMany(Usuario::class, 'grupo_id');
    }

    /**
     * @return HasMany<Zona, $this>
     */
    public function zonas(): HasMany
    {
        return $this->hasMany(Zona::class, 'grupo_id');
    }

    /**
     * @return HasMany<Cultivo, $this>
     */
    public function cultivos(): HasMany
    {
        return $this->hasMany(Cultivo::class, 'grupo_id');
    }

    /**
     * @return HasMany<Dispositivo, $this>
     */
    public function dispositivos(): HasMany
    {
        return $this->hasMany(Dispositivo::class, 'grupo_id');
    }
}
