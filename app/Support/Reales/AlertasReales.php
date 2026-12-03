<?php

namespace App\Support\Reales;

use App\Contracts\Invernadero\AlertasRepository;
use App\Data\Alerta;
use App\Enums\NivelAlerta;
use App\Models\Invernadero\Alerta as AlertaModelo;
use App\Support\Reloj;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * El backend registra una alerta por cada lectura fuera de rango. Aquí se agrupan las seguidas
 * de la misma magnitud, tipo y estado de atención en un solo evento.
 */
final class AlertasReales implements AlertasRepository
{
    /**
     * @var Collection<int, Alerta>|null
     */
    private ?Collection $alertas = null;

    public function __construct(private readonly Contexto $contexto) {}

    public function todas(): Collection
    {
        return $this->alertas ??= $this->eventos()->map($this->convertir(...))->values();
    }

    public function pendientes(): int
    {
        return $this->todas()->where('atendida', false)->count();
    }

    /**
     * El id de un evento es "primera-última" alerta del grupo.
     */
    public function marcarAtendida(string $id, bool $atendida): void
    {
        [$primera, $ultima] = array_map(intval(...), explode('-', "{$id}-0"));

        $alerta = AlertaModelo::query()->where('grupo_id', $this->contexto->grupoId())->find($primera);

        if ($alerta === null) {
            return;
        }

        AlertaModelo::query()
            ->where('grupo_id', $alerta->grupo_id)
            ->whereIn('sensor_id', fn (Builder $sensores): Builder => $sensores->select('id')->from('sensor')->where(
                'magnitud_id',
                fn (Builder $sensor): Builder => $sensor->select('magnitud_id')->from('sensor')->where('id', $alerta->sensor_id),
            ))
            ->where('tipo', $alerta->tipo)
            ->where('atendida', ! $atendida)
            ->whereBetween('id', [$primera, max($primera, $ultima)])
            ->update([
                'atendida' => $atendida,
                'atendida_por' => $atendida ? $this->contexto->usuarioId() : null,
                'atendida_en' => $atendida ? Reloj::ahora() : null,
                'editado_por' => $this->contexto->usuarioId(),
            ]);

        $this->alertas = null;
    }

    /**
     * @return Collection<int, object>
     */
    private function eventos(): Collection
    {
        $conexion = (new AlertaModelo)->getConnection();
        $anterior = 'lag(a.fecha_hora) over (partition by s.magnitud_id, a.tipo, a.atendida order by a.fecha_hora, a.id)';
        $segundos = $conexion->getDriverName() === 'pgsql'
            ? "extract(epoch from a.fecha_hora - {$anterior})"
            : "strftime('%s', a.fecha_hora) - strftime('%s', {$anterior})";

        $marcadas = $conexion->table('alerta as a')
            ->join('sensor as s', 's.id', '=', 'a.sensor_id')
            ->select('a.*', 's.magnitud_id')
            ->selectRaw("case when {$segundos} <= ? then 0 else 1 end as inicia", [config('invernadero.alertas_pausa_minutos') * 60])
            ->where('a.grupo_id', $this->contexto->grupoId())
            ->where('a.eliminado', false)
            ->where('a.fecha_hora', '>=', Reloj::ahora()->subDays(config('invernadero.alertas_dias')));

        $numeradas = $conexion->query()
            ->fromSub($marcadas, 'm')
            ->select('m.*')
            ->selectRaw('sum(inicia) over (partition by magnitud_id, tipo, atendida order by fecha_hora, id) as evento');

        return $conexion->query()
            ->fromSub($numeradas, 'n')
            ->join('magnitud as m', 'm.id', '=', 'n.magnitud_id')
            ->select('n.magnitud_id', 'n.tipo', 'n.atendida', 'n.evento', 'm.nombre as magnitud', 'm.unidad')
            ->selectRaw('min(n.id) as primera, max(n.id) as ultima, count(*) as total')
            ->selectRaw('min(n.fecha_hora) as desde, max(n.fecha_hora) as hasta')
            ->selectRaw('min(n.valor) as valor_minimo, max(n.valor) as valor_maximo, max(n.limite) as limite')
            ->selectRaw("max(case n.nivel when 'critico' then 3 when 'alto' then 2 when 'medio' then 2 else 1 end) as gravedad")
            ->groupBy('n.magnitud_id', 'n.tipo', 'n.atendida', 'n.evento', 'm.nombre', 'm.unidad')
            ->orderByDesc('hasta')
            ->orderByDesc('ultima')
            ->get();
    }

    private function convertir(object $evento): Alerta
    {
        $esMaximo = $evento->tipo === 'maximo';
        $numero = fn (mixed $valor): string => number_format((float) $valor, fmod((float) $valor, 1.0) === 0.0 ? 0 : 1)." {$evento->unidad}";
        $desde = CarbonImmutable::parse($evento->desde)->setTimezone(config('app.timezone'));
        $hasta = CarbonImmutable::parse($evento->hasta)->setTimezone(config('app.timezone'));

        $detalle = [
            $numero($esMaximo ? $evento->valor_maximo : $evento->valor_minimo),
            ($esMaximo ? 'Máximo ' : 'Mínimo ').$numero($evento->limite),
        ];

        if ($evento->total > 1) {
            $detalle[] = number_format((int) $evento->total).' lecturas fuera de rango desde '.Str::lcfirst(Reloj::relativa($desde));
        }

        return new Alerta(
            "{$evento->primera}-{$evento->ultima}",
            match ((int) $evento->gravedad) {
                3 => NivelAlerta::Critica,
                2 => NivelAlerta::Advertencia,
                default => NivelAlerta::Info,
            },
            $evento->magnitud.($esMaximo ? ' por encima del máximo' : ' por debajo del mínimo'),
            implode(' · ', $detalle),
            $hasta,
            (bool) $evento->atendida,
        );
    }
}
