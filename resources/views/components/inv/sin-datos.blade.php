@props(['fecha' => null])

<p {{ $attributes->class(['inv-sin-datos']) }}>
    @svg('inv-info')
    <span>
        {{ \App\Data\Sensor::SIN_DATOS }}
        @if ($fecha)
            <small>Última lectura: {{ \App\Support\Reloj::relativa($fecha) }}</small>
        @endif
        @if ($slot->isNotEmpty())
            <small>{{ $slot }}</small>
        @endif
    </span>
</p>
