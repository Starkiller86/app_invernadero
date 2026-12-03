<?php

namespace App\Models\Invernadero;

use App\Models\Invernadero\Concerns\EsDelInvernadero;
use Database\Factories\Invernadero\LecturaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['grupo_id', 'sensor_id', 'valor', 'fecha_hora', 'creado_por', 'editado_por'])]
class Lectura extends Model
{
    /** @use HasFactory<LecturaFactory> */
    use EsDelInvernadero, HasFactory;

    protected $table = 'lectura';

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
