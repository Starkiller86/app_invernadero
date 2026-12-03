<?php

namespace App\Models\Invernadero;

use App\Models\Invernadero\Concerns\EsDelInvernadero;
use Database\Factories\Invernadero\AlertaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['grupo_id', 'zona_id', 'sensor_id', 'atendida_por', 'tipo', 'nivel', 'valor', 'limite', 'mensaje', 'fecha_hora', 'atendida', 'atendida_en', 'creado_por', 'editado_por'])]
class Alerta extends Model
{
    /** @use HasFactory<AlertaFactory> */
    use EsDelInvernadero, HasFactory;

    protected $table = 'alerta';

    /**
     * @return BelongsTo<Sensor, $this>
     */
    public function sensor(): BelongsTo
    {
        return $this->belongsTo(Sensor::class, 'sensor_id');
    }

    /**
     * @return BelongsTo<Zona, $this>
     */
    public function zona(): BelongsTo
    {
        return $this->belongsTo(Zona::class, 'zona_id');
    }

    /**
     * @return BelongsTo<Usuario, $this>
     */
    public function atendidaPor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'atendida_por');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'valor' => 'float',
            'limite' => 'float',
            'fecha_hora' => 'immutable_datetime',
            'atendida' => 'boolean',
            'atendida_en' => 'immutable_datetime',
        ];
    }
}
