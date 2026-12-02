@props(['icono' => null, 'tono' => 'ok'])

<x-filament::badge
    :color="match ($tono) { 'alerta' => 'danger', 'neutro' => 'gray', default => 'primary' }"
    :icon="$icono ? 'inv-' . $icono : null"
    :attributes="$attributes->class(['inv-insignia', 'inv-insignia-' . $tono])"
>
    {{ $slot }}
</x-filament::badge>
