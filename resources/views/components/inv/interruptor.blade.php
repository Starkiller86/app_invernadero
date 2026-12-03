@props(['actuador'])

@php
    $esManual = $actuador->modo === \App\Enums\ModoActuador::Manual;
    $puedeOperar = auth()->user()?->can('operar-invernadero') ?? false;
@endphp

<button
    type="button"
    role="switch"
    aria-checked="{{ $actuador->encendido ? 'true' : 'false' }}"
    aria-label="{{ $actuador->nombre }}"
    title="{{ match (true) {
        ! $puedeOperar => 'Tu rol solo permite consultar',
        ! $esManual => 'En Automático, las reglas controlan este equipo',
        $actuador->enviando => 'Esperando la confirmación del ESP32',
        default => '',
    } }}"
    wire:click="alternarActuador('{{ $actuador->clave }}')"
    @disabled(! $esManual || ! $puedeOperar || $actuador->enviando)
    {{ $attributes->class(['inv-interruptor', 'inv-encendido' => $actuador->encendido]) }}
>
    <span></span>
</button>
