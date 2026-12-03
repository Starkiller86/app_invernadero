<?php

namespace App\Models\Invernadero;

use App\Models\Invernadero\Concerns\EsDelInvernadero;
use Database\Factories\Invernadero\ActuadorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['grupo_id', 'dispositivo_id', 'tipo', 'nombre', 'estado', 'modo', 'creado_por', 'editado_por'])]
class Actuador extends Model
{
    /** @use HasFactory<ActuadorFactory> */
    use EsDelInvernadero, HasFactory;

    protected $table = 'actuador';

    /**
     * @return BelongsTo<Dispositivo, $this>
     */
    public function dispositivo(): BelongsTo
    {
        return $this->belongsTo(Dispositivo::class, 'dispositivo_id');
    }

    /**
     * @return HasMany<ComandoActuador, $this>
     */
    public function comandos(): HasMany
    {
        return $this->hasMany(ComandoActuador::class, 'actuador_id');
    }

    /**
     * @return HasMany<CambioModo, $this>
     */
    public function cambiosModo(): HasMany
    {
        return $this->hasMany(CambioModo::class, 'actuador_id');
    }

    /**
     * @return HasOne<ComandoActuador, $this>
     */
    public function comandoPendiente(): HasOne
    {
        return $this->hasOne(ComandoActuador::class, 'actuador_id')->where('estado', 'pendiente')->latest('id');
    }

    /**
     * @return HasOne<ComandoActuador, $this>
     */
    public function ultimoConfirmado(): HasOne
    {
        return $this->hasOne(ComandoActuador::class, 'actuador_id')->ofMany(
            ['id' => 'max'],
            fn (Builder $consulta): Builder => $consulta->whereNotNull('confirmado_en')->where('eliminado', false),
        );
    }
}
