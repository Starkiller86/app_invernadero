<?php

namespace App\Data;

final readonly class Sensor
{
    public function __construct(
        public string $clave,
        public string $nombre,
        public string $nombreCorto,
        public string $tipo,
        public string $unidad,
        public int $decimales,
        public string $icono,
        public string $color,
        public float $valor,
        public float $cambio,
        public ?float $minimo,
        public ?float $maximo,
        public string $etiquetaRango,
        public bool $opcional = false,
    ) {}

    public function estaEnRango(?float $valor = null): bool
    {
        $valor ??= $this->valor;

        return ($this->minimo === null || $valor >= $this->minimo)
            && ($this->maximo === null || $valor <= $this->maximo);
    }

    public function formatear(?float $valor = null, bool $conUnidad = true): string
    {
        return number_format($valor ?? $this->valor, $this->decimales).($conUnidad ? " {$this->unidad}" : '');
    }

    public function rango(): string
    {
        $limites = array_map(
            $this->compacto(...),
            array_filter([$this->minimo, $this->maximo], fn (?float $limite): bool => $limite !== null),
        );

        return implode('–', $limites)." {$this->unidad}";
    }

    /**
     * El selector U+FE0E evita que el navegador dibuje la flecha como emoji.
     */
    public function cambioFormateado(): string
    {
        return ($this->cambio < 0 ? '↘' : '↗').'︎ '.$this->compacto(abs($this->cambio))." {$this->unidad}";
    }

    /**
     * Formatea sin decimales cuando el valor es entero.
     */
    public function compacto(float $valor): string
    {
        return number_format($valor, fmod($valor, 1.0) === 0.0 ? 0 : 1);
    }
}
