<?php

namespace App\Support\Reales;

use App\Contracts\Invernadero\DispositivosRepository;
use App\Data\Nodo;
use App\Models\Invernadero\Dispositivo;
use App\Support\Reloj;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

final class DispositivosReales implements DispositivosRepository
{
    /**
     * @var Collection<int, Nodo>|null
     */
    private ?Collection $nodos = null;

    public function __construct(private readonly Contexto $contexto) {}

    public function nodos(): Collection
    {
        return $this->nodos ??= Dispositivo::query()
            ->where('grupo_id', $this->contexto->grupoId())
            ->where('zona_id', $this->contexto->zona()?->id)
            ->orderBy('id')
            ->get()
            ->toBase()
            ->map(fn (Dispositivo $dispositivo): Nodo => new Nodo(
                nombre: $dispositivo->nombre,
                enLinea: $dispositivo->enLinea(),
                segundosDesdeConexion: $dispositivo->ultima_conexion === null
                    ? null
                    : (int) max(0, $dispositivo->ultima_conexion->diffInSeconds(Reloj::ahora())),
                intervaloSegundos: $dispositivo->intervalo_seg,
                ultimaVerificacion: Reloj::ahora(),
                protocolo: 'HTTP',
                mac: $dispositivo->mac,
                estado: $dispositivo->estado,
            ));
    }

    public function nodo(): Nodo
    {
        return $this->nodos()->first() ?? new Nodo('Sin nodo registrado', false, null, 30, protocolo: 'HTTP');
    }

    public function comprobarConexion(): bool
    {
        $this->nodos = null;

        return $this->nodos()->isNotEmpty() && $this->nodos()->every(fn (Nodo $nodo): bool => $nodo->enLinea);
    }

    public function servidorDisponible(): ?bool
    {
        $url = config('invernadero.backend_url');

        if (blank($url)) {
            return null;
        }

        try {
            return Http::connectTimeout(3)->timeout(5)->get(rtrim($url, '/').'/health')->successful();
        } catch (ConnectionException) {
            return false;
        }
    }
}
