<?php

namespace App\Models\Invernadero;

use App\Models\Invernadero\Concerns\EsDelInvernadero;
use Database\Factories\Invernadero\SensorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['grupo_id', 'dispositivo_id', 'magnitud_id', 'codigo', 'modelo', 'cal_seco', 'cal_mojado', 'activo', 'creado_por', 'editado_por'])]
class Sensor extends Model
{
    /** @use HasFactory<SensorFactory> */
    use EsDelInvernadero, HasFactory;

    protected $table = 'sensor';

    /**
     * @return BelongsTo<Dispositivo, $this>
     */
    public function dispositivo(): BelongsTo
    {
        return $this->belongsTo(Dispositivo::class, 'dispositivo_id');
    }

    /**
     * @return BelongsTo<Magnitud, $this>
     */
    public function magnitud(): BelongsTo
    {
        return $this->belongsTo(Magnitud::class, 'magnitud_id');
    }

    /**
     * @return HasMany<Lectura, $this>
     */
    public function lecturas(): HasMany
    {
        return $this->hasMany(Lectura::class, 'sensor_id');
    }

    /**
     * @return HasMany<Alerta, $this>
     */
    public function alertas(): HasMany
    {
        return $this->hasMany(Alerta::class, 'sensor_id');
    }

    /**
     * @return HasOne<LecturaActual, $this>
     */
    public function lecturaActual(): HasOne
    {
        return $this->hasOne(LecturaActual::class, 'sensor_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }
}
