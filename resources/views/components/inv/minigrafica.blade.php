@props(['valores', 'color'])

@php
    $minimo = $valores->min();
    $amplitud = $valores->max() - $minimo ?: 1;
    $paso = 108 / max($valores->count() - 1, 1);
    $puntos = $valores
        ->values()
        ->map(fn (float $valor, int $indice): string => round($indice * $paso, 1) . ',' . round(28 - (26 * ($valor - $minimo)) / $amplitud, 1))
        ->implode(' ');
@endphp

@if ($valores->isNotEmpty())
<svg class="inv-minigrafica" viewBox="0 0 108 30" width="108" height="30" aria-hidden="true">
    <polyline
        points="{{ $puntos }}"
        fill="none"
        stroke="{{ $color }}"
        stroke-width="1.75"
        stroke-linejoin="round"
        stroke-linecap="round"
    />
</svg>
@endif
