<?php

namespace App\Models\Invernadero;

use App\Enums\ModoActuador;
use App\Models\Invernadero\Concerns\EsDelInvernadero;
use Database\Factories\Invernadero\CambioModoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['grupo_id', 'actuador_id', 'usuario_id', 'modo', 'creado_por', 'editado_por'])]
class CambioModo extends Model
{
    /** @use HasFactory<CambioModoFactory> */
    use EsDelInvernadero, HasFactory;

    protected $table = 'cambio_modo';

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
            'modo' => ModoActuador::class,
        ];
    }
}
