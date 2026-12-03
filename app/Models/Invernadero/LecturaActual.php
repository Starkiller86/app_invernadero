<?php

namespace App\Models\Invernadero;

use App\Models\Invernadero\Concerns\EsDelInvernadero;
use Database\Factories\Invernadero\LecturaActualFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['sensor_id', 'grupo_id', 'valor', 'fecha_hora', 'creado_por', 'editado_por'])]
class LecturaActual extends Model
{
    /** @use HasFactory<LecturaActualFactory> */
    use EsDelInvernadero, HasFactory;

    protected $table = 'lectura_actual';

    public $incrementing = false;

    protected $primaryKey = 'sensor_id';

    /**
     * @return BelongsTo<Sensor, $this>
     */
    public function sensor(): BelongsTo
    {
        return $this->belongsTo(Sensor::class, 'sensor_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'valor' => 'float',
            'fecha_hora' => 'immutable_datetime',
        ];
    }
}
