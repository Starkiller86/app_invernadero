<?php

namespace App\Support\Simulados;

use App\Contracts\Invernadero\AlertasRepository;
use App\Data\Alerta;
use App\Enums\NivelAlerta;
use App\Support\Reloj;
use Illuminate\Support\Collection;

final class AlertasSimuladas implements AlertasRepository
{
    private const string SESION = 'invernadero.alertas';

    public function todas(): Collection
    {
        $hoy = Reloj::ahora();
        $ayer = $hoy->subDay();
        $cambios = session(self::SESION, []);

        return collect([
            ['nodo-restablecido', NivelAlerta::Info, 'Conexión con el nodo restablecida', 'El ESP32 volvió a enviar datos. Interrupción de 18 s.', $hoy->setTime(11, 58), false],
            ['temperatura-alta', NivelAlerta::Advertencia, 'Temperatura del aire por encima del máximo', '29.1 °C · Máximo 27 °C. Volvió a rango a las 10:45 h.', $hoy->setTime(10, 15), true],
            ['suelo-seco', NivelAlerta::Critica, 'Humedad de suelo por debajo del mínimo', '38 % · Mínimo 40 %. Riego automático; recuperada a las 08:48 h.', $hoy->setTime(8, 40), true],
            ['umbrales-actualizados', NivelAlerta::Info, 'Umbrales de Jitomate actualizados', 'Ana Villalobos guardó la configuración del cultivo.', $ayer->setTime(17, 20), false],
            ['iluminacion-apagada', NivelAlerta::Info, 'Iluminación apagada manualmente', 'Luis Mendoza apagó la iluminación. Modo manual.', $ayer->setTime(16, 10), true],
        ])->map(function (array $alerta) use ($cambios): Alerta {
            [$id, $nivel, $titulo, $detalle, $fecha, $atendida] = $alerta;

            return new Alerta($id, $nivel, $titulo, $detalle, $fecha, $cambios[$id] ?? $atendida);
        });
    }

    public function pendientes(): int
    {
        return $this->todas()->where('atendida', false)->count();
    }

    public function marcarAtendida(string $id, bool $atendida): void
    {
        if ($this->todas()->contains('id', $id)) {
            session([self::SESION => [...session(self::SESION, []), $id => $atendida]]);
        }
    }
}
