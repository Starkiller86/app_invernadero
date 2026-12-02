@props(['activa' => false])

<button
    type="button"
    aria-pressed="{{ $activa ? 'true' : 'false' }}"
    {{ $attributes->class(['inv-opcion', 'inv-activa' => $activa]) }}
>
    {{ $slot }}
</button>
