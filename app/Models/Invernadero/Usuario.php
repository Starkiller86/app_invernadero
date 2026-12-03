<?php

namespace App\Models\Invernadero;

use App\Contracts\Invernadero\TieneRol;
use App\Enums\Rol;
use App\Models\Invernadero\Concerns\EsDelInvernadero;
use Database\Factories\Invernadero\UsuarioFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Cuenta de acceso de la base real. Expone `name` y `email` como las cuentas de demostración.
 */
#[Fillable(['grupo_id', 'nombre', 'correo', 'password_hash', 'rol', 'activo', 'creado_por', 'editado_por'])]
#[Hidden(['password_hash', 'remember_token'])]
class Usuario extends Authenticatable implements FilamentUser, TieneRol
{
    /** @use HasFactory<UsuarioFactory> */
    use EsDelInvernadero, HasFactory;

    protected $table = 'usuario';

    protected $authPasswordName = 'password_hash';

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->activo;
    }

    public function rolInvernadero(): Rol
    {
        return Rol::desdeBase($this->rol);
    }

    /**
     * @return BelongsTo<Grupo, $this>
     */
    public function grupo(): BelongsTo
    {
        return $this->belongsTo(Grupo::class, 'grupo_id');
    }

    /**
     * @return Attribute<string, never>
     */
    protected function name(): Attribute
    {
        return Attribute::get(fn (): string => $this->nombre);
    }

    /**
     * @return Attribute<string, never>
     */
    protected function email(): Attribute
    {
        return Attribute::get(fn (): string => $this->correo);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
            'password_hash' => 'hashed',
        ];
    }
}
