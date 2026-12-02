@props(['icono', 'titulo' => null])

<div {{ $attributes->class(['inv-aviso']) }}>
    @svg('inv-' . $icono)
    <div>
        @if ($titulo)
            <strong>{{ $titulo }}</strong>
        @endif

        <p>{{ $slot }}</p>
    </div>
</div>
