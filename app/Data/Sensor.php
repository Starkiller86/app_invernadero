<?php

namespace App\Data;

use Carbon\CarbonImmutable;

/**
 * `valor` es nulo si nunca llegó una lectura; `vigente` es falso si la última ya es antigua.
 * `cantidad` son los sensores físicos que miden el dato y `enviando`, los que tienen lectura actual.
 */
final readonly class Sensor
{
    public const string SIN_DATOS = 'No hay información disponible';

    public function __construct(
        public string $clave,
        public string $nombre,
        public string $nombreCorto,
        public string $tipo,
        public string $unidad,
        public int $decimales,
        public string $icono,
        public string $color,
        public ?float $valor,
        public ?float $cambio,
        public ?float $minimo,
        public ?float $maximo,
        public string $etiquetaRango,
        public bool $opcional = false,
        public ?CarbonImmutable $fecha = null,
        public bool $vigente = true,
        public int $cantidad = 1,
        public int $enviando = 1,
    ) {}

    public function disponible(): bool
    {
        return $this->valor !== null && $this->vigente;
    }

    public function estaEnRango(?float $valor = null): bool
    {
        $valor ??= $this->valor;

        return $valor !== null
            && ($this->minimo === null || $valor >= $this->minimo)
            && ($this->maximo === null || $valor <= $this->maximo);
    }

    /**
     * Sin argumento formatea la lectura actual.
     */
    public function formatear(?float $valor = null, bool $conUnidad = true): string
    {
        if ($valor === null && ! $this->disponible()) {
            return self::SIN_DATOS;
        }

        return number_format($valor ?? $this->valor, $this->decimales).($conUnidad ? " {$this->unidad}" : '');
    }

    public function rango(): string
    {
        $limites = array_map(
            $this->compacto(...),
            array_filter([$this->minimo, $this->maximo], fn (?float $limite): bool => $limite !== null),
        );

        return $limites === [] ? 'sin definir' : implode('–', $limites)." {$this->unidad}";
    }

    /**
     * El selector U+FE0E evita que el navegador dibuje la flecha como emoji.
     */
    public function cambioFormateado(): string
    {
        return $this->cambio === null
            ? ''
            : ($this->cambio < 0 ? '↘' : '↗')."\u{FE0E} ".$this->compacto(abs($this->cambio))." {$this->unidad}";
    }

    /**
     * Formatea sin decimales cuando el valor es entero.
     */
    public function compacto(float $valor): string
    {
        return number_format($valor, fmod($valor, 1.0) === 0.0 ? 0 : 1);
    }
}
