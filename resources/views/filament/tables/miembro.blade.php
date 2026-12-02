@php
    $miembro = $getRecord();
@endphp

<div class="inv-miembro">
    <span class="inv-avatar">{{ \App\Data\Miembro::iniciales($miembro['nombre']) }}</span>
    <strong>{{ $miembro['nombre'] }}{{ $miembro['esPropia'] ? ' · Tú' : '' }}</strong>
</div>
