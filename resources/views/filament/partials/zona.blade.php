@inject('zonas', 'App\Contracts\Invernadero\ZonasRepository')

@php
    $activa = filament()->auth()->check() ? $zonas->activa() : null;
    $esReal = config('invernadero.fuente') === 'real';
@endphp

<div class="inv-zona">
    <span>PROYECTO UTEQ</span>
    @if ($activa === null)
        <strong>No hay información disponible</strong>
        <span>Sin zonas registradas</span>
    @elseif ($zonas->todas()->count() > 1)
        <form method="post" action="{{ route('filament.admin.zona.elegir') }}">
            @csrf
            <select name="zona" aria-label="Zona que se consulta" title="{{ $activa->nombre }}" onchange="this.form.submit()">
                @foreach ($zonas->todas() as $zona)
                    <option value="{{ $zona->id }}" @selected($zona->id === $activa->id)>{{ $zona->nombre }}</option>
                @endforeach
            </select>
            <noscript><button type="submit">Ver zona</button></noscript>
        </form>
        <span>{{ $activa->invernadero }}</span>
    @else
        <strong>{{ $activa->nombre }}</strong>
        <span>{{ $esReal ? $activa->invernadero : 'Querétaro, México' }}</span>
    @endif
</div>
