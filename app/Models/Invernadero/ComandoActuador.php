<?php

namespace App\Models\Invernadero;

use App\Models\Invernadero\Concerns\EsDelInvernadero;
use Database\Factories\Invernadero\ComandoActuadorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['grupo_id', 'usuario_id', 'actuador_id', 'accion', 'duracion_seg', 'origen', 'estado', 'confirmado_en', 'creado_por', 'editado_por'])]
class ComandoActuador extends Model
{
    /** @use HasFactory<ComandoActuadorFactory> */
    use EsDelInvernadero, HasFactory;

    protected $table = 'comando_actuador';

    /**
     * @return BelongsTo<Actuador, $this>
     */
    public function actuador(): BelongsTo
    {
        return $this->belongsTo(Actuador::class, 'actuador_id');
    }

    /**
     * @return BelongsTo<Usuario, $this>
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'duracion_seg' => 'integer',
            'confirmado_en' => 'immutable_datetime',
        ];
    }
}
