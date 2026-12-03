<?php

namespace App\Filament\Concerns;

use App\Contracts\Invernadero\ActuadoresRepository;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

trait ControlaActuadores
{
    public function alternarActuador(string $clave): void
    {
        Gate::authorize('operar-invernadero');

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

        $actuador = $actuadores->todos()->get($clave);

        if ($actuador->enviando) {
            Notification::make()
                ->title("{$actuador->nombre}: orden enviada")
                ->body('El estado cambiará cuando el ESP32 la confirme.')
                ->info()
                ->send();

            return;
        }

        Notification::make()
            ->title("{$actuador->nombre}: ".Str::lower($actuador->estado))
            ->success()
            ->send();
    }
}
