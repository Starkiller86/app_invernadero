@inject('alertas', 'App\Contracts\Invernadero\AlertasRepository')

@php
    $pendientes = $alertas->pendientes();
@endphp

<div class="inv-avisos">
    <span class="inv-avisos-fecha">{{ \App\Support\Simulados\Reloj::ahora()->translatedFormat('j M Y · H:i') }} h</span>
    <a href="{{ \App\Filament\Pages\Alertas::getUrl() }}" aria-label="Alertas pendientes: {{ $pendientes }}">
        @svg('inv-bell')
        @if ($pendientes)
            <span class="inv-contador">{{ $pendientes }}</span>
        @endif
    </a>
</div>
