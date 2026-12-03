<?php

namespace App\Models\Invernadero;

use App\Models\Invernadero\Concerns\EsDelInvernadero;
use App\Support\Reloj;
use Database\Factories\Invernadero\DispositivoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['grupo_id', 'zona_id', 'nombre', 'mac', 'api_key_hash', 'intervalo_seg', 'estado', 'ultima_conexion', 'creado_por', 'editado_por'])]
#[Hidden(['api_key_hash'])]
class Dispositivo extends Model
{
    /** @use HasFactory<DispositivoFactory> */
    use EsDelInvernadero, HasFactory;

    protected $table = 'dispositivo';

    /**
     * @return BelongsTo<Grupo, $this>
     */
    public function grupo(): BelongsTo
    {
        return $this->belongsTo(Grupo::class, 'grupo_id');
    }

    /**
     * @return BelongsTo<Zona, $this>
     */
    public function zona(): BelongsTo
    {
        return $this->belongsTo(Zona::class, 'zona_id');
    }

    /**
     * @return HasMany<Sensor, $this>
     */
    public function sensores(): HasMany
    {
        return $this->hasMany(Sensor::class, 'dispositivo_id');
    }

    /**
     * @return HasMany<Actuador, $this>
     */
    public function actuadores(): HasMany
    {
        return $this->hasMany(Actuador::class, 'dispositivo_id');
    }

    /**
     * Antigüedad máxima de un dato para considerarlo actual.
     */
    public function toleranciaSegundos(): int
    {
        return max(3 * $this->intervalo_seg, 120);
    }

    public function enLinea(): bool
    {
        return $this->estado === 'activo'
            && $this->ultima_conexion !== null
            && $this->ultima_conexion >= Reloj::ahora()->subSeconds($this->toleranciaSegundos());
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ultima_conexion' => 'immutable_datetime',
            'intervalo_seg' => 'integer',
        ];
    }
}
