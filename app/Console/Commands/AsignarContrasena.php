<?php

namespace App\Console\Commands;

use App\Models\Invernadero\Usuario;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

use function Laravel\Prompts\password;

#[Signature('invernadero:contrasena {correo : Correo de una cuenta de la base real}')]
#[Description('Asigna una contraseña nueva a una cuenta del invernadero')]
class AsignarContrasena extends Command
{
    public function handle(): int
    {
        $usuario = Usuario::query()->where('correo', $this->argument('correo'))->first();

        if ($usuario === null) {
            $this->error('No existe una cuenta con ese correo.');

            return self::FAILURE;
        }

        $contrasena = password(
            label: "Nueva contraseña para {$usuario->nombre}",
            required: 'Escribe una contraseña.',
            validate: fn (string $valor): ?string => mb_strlen($valor) < 8 ? 'Usa al menos 8 caracteres.' : null,
        );

        $usuario->update(['password_hash' => $contrasena]);

        $this->info('Contraseña actualizada.');

        return self::SUCCESS;
    }
}
