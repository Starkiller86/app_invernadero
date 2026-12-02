<?php

namespace App\Filament\Concerns;

use App\Contracts\Invernadero\ActuadoresRepository;
use Filament\Notifications\Notification;
use Illuminate\Support\Str;

trait ControlaActuadores
{
    public function alternarActuador(string $clave): void
    {
        $actuadores = app(ActuadoresRepository::class);
        $actuador = $actuadores->todos()->get($clave);

        if ($actuador === null) {
            return;
        }

        if (! $actuadores->cambiarEncendido($clave, ! $actuador->encendido, auth()->user()->name)) {
            Notification::make()
                ->title('El ESP32 controla este equipo')
                ->body('Selecciona el modo Manual para encenderlo o apagarlo directamente.')
                ->warning()
                ->send();

            return;
        }

        Notification::make()
            ->title("{$actuador->nombre}: ".Str::lower($actuadores->todos()->get($clave)->estado))
            ->success()
            ->send();
    }
}
