@inject('invernadero', 'App\Contracts\Invernadero\InvernaderoRepository')

@php
    $actual = filament()->auth()->check() ? $invernadero->actual() : null;
    $esReal = config('invernadero.fuente') === 'real';
@endphp

<div class="inv-ubicacion">
    <span>PROYECTO UTEQ</span>
    <strong>{{ $actual?->etiqueta ?? 'Invernadero' }}</strong>
    <span>{{ $esReal ? ($actual?->cultivo ?? \App\Data\Sensor::SIN_DATOS) : 'Querétaro, México' }}</span>
</div>
