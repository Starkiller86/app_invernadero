@props(['alerta'])

<article {{ $attributes->class(['inv-evento']) }}>
    <div class="inv-fila">
        <x-inv.insignia :icono="$alerta->nivel->icono()" :tono="$alerta->nivel->tono()">{{ $alerta->nivel->getLabel() }}</x-inv.insignia>
        <time datetime="{{ $alerta->fecha->toIso8601String() }}">{{ \App\Support\Simulados\Reloj::relativa($alerta->fecha) }}</time>
    </div>
    <h3>{{ $alerta->titulo }}</h3>
    <p>{{ $alerta->detalle }}</p>
    {{ $slot }}
</article>
