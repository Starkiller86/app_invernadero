<?php

namespace App\Support\Reales;

use App\Contracts\Invernadero\ActuadoresRepository;
use App\Contracts\Invernadero\LecturasRepository;
use App\Data\AccionActuador;
use App\Data\Actuador;
use App\Data\Sensor;
use App\Enums\ModoActuador;
use App\Models\Invernadero\Actuador as ActuadorModelo;
use App\Models\Invernadero\CambioModo;
use App\Models\Invernadero\ComandoActuador;
use App\Support\Reloj;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Encender o apagar crea una orden pendiente; el estado cambia cuando el ESP32 la confirma.
 * Las reglas automáticas se aplican en `backend/app/automation.py`.
 */
final class ActuadoresReales implements ActuadoresRepository
{
    /**
     * Tiempo tras el cual una orden sin confirmar se puede reemplazar.
     */
    private const int ESPERA_SEGUNDOS = 120;

    /**
     * Tipo => descripción, icono, sensor que lo gobierna y texto de la regla.
     */
    private const array TIPOS = [
        'bomba' => ['Bomba / electroválvula', 'droplets', 'humedad_suelo', 'Regar si humedad de suelo <'],
        'ventilador' => ['Ventilador / extractor', 'fan', 'temperatura_aire', 'Ventilar si temperatura del aire >'],
        'calefactor' => ['Calefactor', 'thermometer', 'temperatura_aire', 'Calentar si temperatura del aire <'],
        'lampara' => ['Lámpara de apoyo', 'lightbulb', 'luz', 'Iluminar de 06:00 a 20:00 h si la luz <'],
    ];

    /**
     * @var Collection<string, Actuador>|null
     */
    private ?Collection $actuadores = null;

    public function __construct(
        private readonly Contexto $contexto,
        private readonly LecturasRepository $lecturas,
    ) {}

    public function todos(): Collection
    {
        return $this->actuadores ??= $this->consulta()
            ->with(['dispositivo', 'comandoPendiente', 'ultimoConfirmado'])
            ->orderBy('id')
            ->get()
            ->toBase()
            ->map($this->convertir(...))
            ->keyBy('clave');
    }

    public function cambiarModo(string $clave, ModoActuador $modo, string $usuario): void
    {
        $this->modificar($clave, function (ActuadorModelo $actuador) use ($modo): bool {
            if ($actuador->modo === $modo->value) {
                return false;
            }

            $actuador->update(['modo' => $modo->value, 'editado_por' => $this->contexto->usuarioId()]);
            $this->cancelarPendientes($actuador);

            CambioModo::query()->create([
                'grupo_id' => $actuador->grupo_id,
                'actuador_id' => $actuador->id,
                'usuario_id' => $this->contexto->usuarioId(),
                'modo' => $modo,
                'creado_por' => $this->contexto->usuarioId(),
            ]);

            return true;
        });
    }

    public function cambiarEncendido(string $clave, bool $encendido, string $usuario): bool
    {
        return $this->modificar($clave, function (ActuadorModelo $actuador) use ($encendido): bool {
            if ($actuador->modo !== ModoActuador::Manual->value) {
                return false;
            }

            if ($this->esperaConfirmacion($actuador->comandoPendiente)) {
                return true;
            }

            $this->cancelarPendientes($actuador);

            ComandoActuador::query()->create([
                'grupo_id' => $actuador->grupo_id,
                'usuario_id' => $this->contexto->usuarioId(),
                'actuador_id' => $actuador->id,
                'accion' => $encendido ? 'encender' : 'apagar',
                'origen' => 'manual',
                'estado' => 'pendiente',
                'creado_por' => $this->contexto->usuarioId(),
            ]);

            return true;
        });
    }

    public function historial(int $limite): Collection
    {
        $deLaZona = fn (Builder $consulta): Builder => $consulta->whereIn('actuador_id', $this->todos()->keys());

        $comandos = ComandoActuador::query()
            ->tap($deLaZona)
            ->with(['actuador', 'usuario'])
            ->latest('id')
            ->limit($limite)
            ->get()
            ->toBase()
            ->map(fn (ComandoActuador $comando): AccionActuador => new AccionActuador(
                $comando->confirmado_en ?? $comando->creado_en,
                $comando->actuador?->nombre ?? 'Actuador',
                ($comando->accion === 'encender' ? 'Encender' : 'Apagar').match ($comando->estado) {
                    'pendiente' => ' · Pendiente',
                    'fallido' => $comando->confirmado_en === null ? ' · Cancelada' : ' · Fallida',
                    default => '',
                },
                match ($comando->origen) {
                    'automatico' => 'Automático',
                    'programado' => 'Programado',
                    default => 'Usuario · '.($comando->usuario?->nombre ?? 'Cuenta eliminada'),
                },
            ));

        $modos = CambioModo::query()
            ->tap($deLaZona)
            ->with(['actuador', 'usuario'])
            ->latest('id')
            ->limit($limite)
            ->get()
            ->toBase()
            ->map(fn (CambioModo $cambio): AccionActuador => new AccionActuador(
                $cambio->creado_en,
                $cambio->actuador?->nombre ?? 'Actuador',
                'Modo '.mb_strtolower($cambio->modo->getLabel()),
                'Usuario · '.($cambio->usuario?->nombre ?? 'Cuenta eliminada'),
            ));

        return $comandos->concat($modos)->sortByDesc('fecha')->take($limite)->values();
    }

    /**
     * Bloquea el actuador para que dos personas no creen órdenes a la vez.
     *
     * @param  callable(ActuadorModelo): bool  $cambio
     */
    private function modificar(string $clave, callable $cambio): bool
    {
        $resultado = (new ActuadorModelo)->getConnection()->transaction(function () use ($clave, $cambio): bool {
            $actuador = $this->consulta()->lockForUpdate()->find((int) $clave);

            return $actuador !== null && $cambio($actuador);
        });

        $this->actuadores = null;

        return $resultado;
    }

    private function cancelarPendientes(ActuadorModelo $actuador): void
    {
        $actuador->comandos()->where('estado', 'pendiente')->update([
            'estado' => 'fallido',
            'editado_por' => $this->contexto->usuarioId(),
        ]);
    }

    private function esperaConfirmacion(?ComandoActuador $pendiente): bool
    {
        return $pendiente !== null && $pendiente->creado_en >= Reloj::ahora()->subSeconds(self::ESPERA_SEGUNDOS);
    }

    /**
     * @return Builder<ActuadorModelo>
     */
    private function consulta(): Builder
    {
        return ActuadorModelo::query()
            ->where('grupo_id', $this->contexto->grupoId())
            ->whereRelation('dispositivo', 'zona_id', $this->contexto->zona()?->id);
    }

    private function convertir(ActuadorModelo $actuador): Actuador
    {
        [$tipo, $icono, $claveSensor, $regla] = self::TIPOS[$actuador->tipo] ?? ['Otro equipo', 'sliders-horizontal', null, null];
        $sensor = $claveSensor === null ? null : $this->lecturas->sensores()[$claveSensor];
        $modo = ModoActuador::from($actuador->modo);
        $pendiente = $actuador->comandoPendiente;
        $enviando = $this->esperaConfirmacion($pendiente);

        // Si falló la orden de apagar, el equipo sigue encendido y se debe poder reintentar.
        $encendido = $actuador->estado === 'encendido'
            || ($actuador->estado === 'error' && $actuador->ultimoConfirmado?->accion === 'apagar');

        [$reglaTitulo, $reglaDetalle] = $this->regla($modo, $actuador->tipo, $sensor, $regla);

        return new Actuador(
            (string) $actuador->id,
            $actuador->nombre,
            $tipo,
            $icono,
            $modo,
            $encendido,
            match (true) {
                $enviando => 'Enviando…',
                $actuador->estado === 'encendido' => 'Encendido',
                $actuador->estado === 'apagado' => 'Apagado',
                default => 'Error',
            },
            $sensor === null ? 'Sin sensor asociado' : "{$sensor->nombre}: {$sensor->formatear()}",
            $this->nota($pendiente, $enviando, $actuador->ultimoConfirmado),
            $reglaTitulo,
            $reglaDetalle,
            $actuador->dispositivo->enLinea(),
            $enviando,
        );
    }

    private function nota(?ComandoActuador $pendiente, bool $enviando, ?ComandoActuador $ultimo): string
    {
        return match (true) {
            $enviando => 'Esperando la confirmación del ESP32.',
            $pendiente !== null => 'El ESP32 no ha confirmado la última orden. Puedes enviarla de nuevo.',
            $ultimo === null => 'Sin órdenes confirmadas todavía.',
            $ultimo->estado === 'fallido' => 'La última orden falló: '.Reloj::relativa($ultimo->confirmado_en).'.',
            default => 'Última orden confirmada: '.Reloj::relativa($ultimo->confirmado_en).'.',
        };
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function regla(ModoActuador $modo, string $tipo, ?Sensor $sensor, ?string $regla): array
    {
        if ($modo === ModoActuador::Manual) {
            return ['Modo manual: tú decides', 'Las reglas automáticas de este equipo están en pausa.'];
        }

        $limite = $tipo === 'ventilador' ? $sensor?->maximo : $sensor?->minimo;

        if ($sensor === null || $limite === null) {
            return ['Sin regla automática', 'Este equipo no tiene un umbral asociado. Usa el modo Manual.'];
        }

        return [
            "{$regla} {$sensor->compacto($limite)} {$sensor->unidad}",
            $sensor->disponible()
                ? 'El servidor evalúa la regla con cada lectura y envía la orden al ESP32.'
                : 'En espera: no hay información disponible del sensor que la activa.',
        ];
    }
}
