@props(['actuador'])

@php
    $esManual = $actuador->modo === \App\Enums\ModoActuador::Manual;
@endphp

<button
    type="button"
    role="switch"
    aria-checked="{{ $actuador->encendido ? 'true' : 'false' }}"
    aria-label="{{ $actuador->nombre }}"
    title="{{ $esManual ? '' : 'En Automático, el ESP32 controla este equipo' }}"
    wire:click="alternarActuador('{{ $actuador->clave }}')"
    @disabled(! $esManual)
    {{ $attributes->class(['inv-interruptor', 'inv-encendido' => $actuador->encendido]) }}
>
    <span></span>
</button>
