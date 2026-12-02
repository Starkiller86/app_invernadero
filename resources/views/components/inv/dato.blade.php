@props(['etiqueta', 'valor', 'nota'])

<div {{ $attributes->class(['inv-dato']) }}>
    <span>{{ $etiqueta }}</span>
    <strong>{{ $valor }}</strong>
    <span>{{ $nota }}</span>
</div>
