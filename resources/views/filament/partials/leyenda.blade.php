<div class="inv-leyenda">
    @foreach ($sensores as $sensor)
        <span><i style="background: {{ $sensor->color }}"></i>{{ $sensor->nombreCorto }} · {{ $sensor->unidad }}</span>
    @endforeach

    @if ($principal = $sensores->first())
        <span><i class="inv-leyenda-banda"></i>{{ $principal->etiquetaRango }}: {{ $principal->rango() }}</span>
    @endif
</div>
