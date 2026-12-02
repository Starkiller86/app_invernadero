@php
    $pagina = collect(filament()->getNavigation())
        ->flatMap(fn ($grupo) => collect($grupo->getItems()))
        ->first(fn ($elemento) => $elemento->isActive())
        ?->getLabel();
@endphp

<div class="inv-ruta">
    @svg('inv-sprout')
    <span>Mi invernadero</span>
    @if ($pagina)
        <span aria-hidden="true">/</span>
        <span>{{ $pagina }}</span>
    @endif
</div>
