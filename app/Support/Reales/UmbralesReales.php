<?php

namespace App\Support\Reales;

use App\Contracts\Invernadero\UmbralesRepository;
use App\Data\Umbrales;
use App\Models\Invernadero\Cultivo;
use App\Models\Invernadero\Magnitud;
use App\Models\Invernadero\Umbral;
use App\Support\Reloj;

final class UmbralesReales implements UmbralesRepository
{
    /**
     * Máximo que se guarda cuando el límite superior de luz queda vacío.
     */
    private const float LUZ_SIN_LIMITE = 100000;

    public function __construct(private readonly Contexto $contexto) {}

    public function actuales(): Umbrales
    {
        $temperatura = $this->contexto->umbral('TEMP');
        $suelo = $this->contexto->umbral('HUM_SUELO');
        $luz = $this->contexto->umbral('LUZ');
        $aire = $this->contexto->umbral('HUM_AMB');
        $co2 = $this->contexto->umbral('CO2');
        $ultimo = $this->contexto->umbrales()->sortByDesc(fn (Umbral $umbral) => $umbral->editado_en ?? $umbral->creado_en)->first();

        return new Umbrales(
            $temperatura?->minimo,
            $temperatura?->maximo,
            $suelo?->minimo,
            $suelo?->maximo,
            $luz?->minimo,
            $ultimo?->editor?->nombre ?? $ultimo?->creador?->nombre,
            $ultimo?->editado_en ?? $ultimo?->creado_en,
            $luz?->maximo,
            $aire?->minimo,
            $aire?->maximo,
            $co2?->minimo,
            $co2?->maximo,
        );
    }

    /**
     * Valores de Jitomate Cherry definidos por el equipo de base de datos.
     */
    public function recomendados(): Umbrales
    {
        return new Umbrales(18, 28, 65, 85, 15000, null, null, 65000, 60, 80, 500, 1200);
    }

    /**
     * La configuración es única para todo el invernadero.
     */
    public function guardar(Umbrales $umbrales): void
    {
        $limites = [
            'TEMP' => [$umbrales->temperaturaMinima, $umbrales->temperaturaMaxima],
            'HUM_SUELO' => [$umbrales->humedadMinima, $umbrales->humedadMaxima],
            'LUZ' => [$umbrales->luzMinima, $umbrales->luzMaxima ?? self::LUZ_SIN_LIMITE],
            'HUM_AMB' => [$umbrales->humedadAireMinima, $umbrales->humedadAireMaxima],
            'CO2' => [$umbrales->co2Minimo, $umbrales->co2Maximo],
        ];

        $magnitudes = Magnitud::query()
            ->whereIn('codigo', array_keys($limites))
            ->get()
            ->filter(fn (Magnitud $magnitud): bool => ! in_array(null, $limites[$magnitud->codigo], true));

        $filas = $this->contexto->cultivos()->flatMap(
            fn (Cultivo $cultivo): array => $magnitudes->map(fn (Magnitud $magnitud): array => [
                'cultivo_id' => $cultivo->id,
                'magnitud_id' => $magnitud->id,
                'grupo_id' => $this->contexto->grupoId(),
                'minimo' => $limites[$magnitud->codigo][0],
                'maximo' => $limites[$magnitud->codigo][1],
                'creado_por' => $this->contexto->usuarioId(),
                'editado_por' => $this->contexto->usuarioId(),
                'editado_en' => Reloj::ahora(),
                'eliminado' => false,
            ])->all(),
        );

        Umbral::query()->upsert(
            $filas->values()->all(),
            ['cultivo_id', 'magnitud_id'],
            ['minimo', 'maximo', 'editado_por', 'editado_en', 'eliminado'],
        );

        $this->contexto->olvidar();
    }
}
