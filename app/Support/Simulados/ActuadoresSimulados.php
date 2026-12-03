<?php

namespace App\Support\Simulados;

use App\Contracts\Invernadero\ActuadoresRepository;
use App\Contracts\Invernadero\LecturasRepository;
use App\Contracts\Invernadero\UmbralesRepository;
use App\Data\AccionActuador;
use App\Data\Actuador;
use App\Enums\ModoActuador;
use App\Support\Reloj;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

final class ActuadoresSimulados implements ActuadoresRepository
{
    private const string SESION = 'invernadero.actuadores';

    private const string SESION_HISTORIAL = 'invernadero.actuadores_historial';

    public function __construct(
        private readonly LecturasRepository $lecturas,
        private readonly UmbralesRepository $umbrales,
    ) {}

    public function todos(): Collection
    {
        $sensores = $this->lecturas->sensores();
        $umbrales = $this->umbrales->actuales();
        $luzMinima = number_format($umbrales->luzMinima);

        return collect([
            $this->crear(
                'riego', 'Riego', 'Bomba / electroválvula', 'droplets', ModoActuador::Automatico, false, ['Apagado', 'Encendido'],
                "Humedad del suelo: {$sensores['humedad_suelo']->formatear()}",
                'Último riego: hoy, 08:40–08:48 h.',
                ["Regar si humedad de suelo < {$umbrales->humedadMinima} %", 'Se detiene cuando el suelo recupera 42 %. El último ciclo terminó correctamente.'],
                ['Modo manual: tú decides cuándo regar', 'El riego automático está en pausa.'],
            ),
            $this->crear(
                'ventilacion', 'Ventilación', 'Extractor de aire', 'fan', ModoActuador::Automatico, true, ['Apagada', 'Encendida'],
                "Temperatura del aire: {$sensores['temperatura_aire']->formatear()}",
                'En funcionamiento desde las 10:15 h.',
                ["Ventilar si temperatura del aire > {$umbrales->temperaturaMaxima} °C", 'Enfriamiento en curso. Se detendrá al llegar a 24 °C para evitar cambios frecuentes.'],
                ['Modo manual: tú decides cuándo ventilar', 'La ventilación automática está en pausa.'],
            ),
            $this->crear(
                'iluminacion', 'Iluminación', 'Lámpara de apoyo', 'lightbulb', ModoActuador::Manual, false, ['Apagada', 'Encendida'],
                "Luz actual: {$sensores['luz']->formatear()}",
                'Cambio manual: ayer, 16:10 h.',
                ["Iluminar si la luz < {$luzMinima} lux", 'El ESP32 aplicará la regla con la siguiente lectura.'],
                ['Modo manual: tú decides cuándo iluminar', $sensores['luz']->estaEnRango()
                    ? "La luz natural supera el mínimo de {$luzMinima} lux. No hay reglas automáticas activas."
                    : "La luz natural está por debajo del mínimo de {$luzMinima} lux. No hay reglas automáticas activas."],
            ),
        ])->keyBy('clave');
    }

    public function cambiarModo(string $clave, ModoActuador $modo, string $usuario): void
    {
        $actuador = $this->todos()->get($clave);

        if ($actuador === null || $actuador->modo === $modo) {
            return;
        }

        $this->guardar($clave, ['modo' => $modo->value]);
        $this->registrar($actuador->nombre, $modo === ModoActuador::Manual ? 'Modo manual' : 'Modo automático', $usuario);
    }

    public function cambiarEncendido(string $clave, bool $encendido, string $usuario): bool
    {
        $actuador = $this->todos()->get($clave);

        if ($actuador?->modo !== ModoActuador::Manual) {
            return false;
        }

        $this->guardar($clave, ['encendido' => $encendido]);
        $this->registrar($actuador->nombre, $encendido ? 'Encender' : 'Apagar', $usuario);

        return true;
    }

    public function historial(int $limite): Collection
    {
        $hoy = Reloj::ahora();
        $ayer = $hoy->subDay();

        return collect(session(self::SESION_HISTORIAL, []))
            ->map(fn (array $accion): AccionActuador => new AccionActuador(CarbonImmutable::parse($accion[0]), $accion[1], $accion[2], $accion[3]))
            ->concat([
                new AccionActuador($hoy->setTime(10, 15), 'Ventilación', 'Encender', 'Automático · Aire > 27 °C'),
                new AccionActuador($hoy->setTime(8, 48), 'Riego', 'Apagar', 'Automático · Suelo en 42 %'),
                new AccionActuador($hoy->setTime(8, 40), 'Riego', 'Encender', 'Automático · Suelo < 40 %'),
                new AccionActuador($ayer->setTime(16, 10), 'Iluminación', 'Apagar', 'Usuario · Luis Mendoza'),
                new AccionActuador($ayer->setTime(15, 55), 'Iluminación', 'Modo manual', 'Usuario · Luis Mendoza'),
                new AccionActuador($ayer->setTime(7, 30), 'Riego', 'Modo automático', 'Usuario · Ana Villalobos'),
            ])
            ->take($limite)
            ->values();
    }

    /**
     * @param  array{0: string, 1: string}  $estados  Texto de apagado y de encendido.
     * @param  array{0: string, 1: string}  $reglaAutomatica  Título y detalle.
     * @param  array{0: string, 1: string}  $reglaManual  Título y detalle.
     */
    private function crear(string $clave, string $nombre, string $tipo, string $icono, ModoActuador $modo, bool $encendido, array $estados, string $lectura, string $nota, array $reglaAutomatica, array $reglaManual): Actuador
    {
        $cambios = session(self::SESION, [])[$clave] ?? [];
        $modo = ModoActuador::from($cambios['modo'] ?? $modo->value);
        $encendido = $cambios['encendido'] ?? $encendido;

        if (array_key_exists('encendido', $cambios)) {
            $nota = 'Cambio manual: hoy, '.Reloj::ahora()->format('H:i').' h.';
        }

        [$reglaTitulo, $reglaDetalle] = $modo === ModoActuador::Manual ? $reglaManual : $reglaAutomatica;

        return new Actuador($clave, $nombre, $tipo, $icono, $modo, $encendido, $estados[(int) $encendido], $lectura, $nota, $reglaTitulo, $reglaDetalle);
    }

    /**
     * @param  array{modo?: string, encendido?: bool}  $cambios
     */
    private function guardar(string $clave, array $cambios): void
    {
        $guardados = session(self::SESION, []);
        $guardados[$clave] = [...($guardados[$clave] ?? []), ...$cambios];

        session([self::SESION => $guardados]);
    }

    private function registrar(string $actuador, string $accion, string $usuario): void
    {
        session([self::SESION_HISTORIAL => [
            [Reloj::ahora()->toDateTimeString(), $actuador, $accion, "Usuario · {$usuario}"],
            ...session(self::SESION_HISTORIAL, []),
        ]]);
    }
}
