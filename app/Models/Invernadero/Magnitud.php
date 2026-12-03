<?php

namespace App\Models\Invernadero;

use App\Models\Invernadero\Concerns\EsDelInvernadero;
use Database\Factories\Invernadero\MagnitudFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['codigo', 'nombre', 'unidad', 'rango_min', 'rango_max', 'creado_por', 'editado_por'])]
class Magnitud extends Model
{
    /** @use HasFactory<MagnitudFactory> */
    use EsDelInvernadero, HasFactory;

    protected $table = 'magnitud';

    /**
     * @return HasMany<Sensor, $this>
     */
    public function sensores(): HasMany
    {
        return $this->hasMany(Sensor::class, 'magnitud_id');
    }

    /**
     * @return HasMany<Umbral, $this>
     */
    public function umbrales(): HasMany
    {
        return $this->hasMany(Umbral::class, 'magnitud_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rango_min' => 'float',
            'rango_max' => 'float',
        ];
    }
}
