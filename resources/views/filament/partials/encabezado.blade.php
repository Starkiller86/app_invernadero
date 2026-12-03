@inject('zonas', 'App\Contracts\Invernadero\ZonasRepository')

<header class="inv-encabezado">
    <div>
        <p class="inv-ceja">{{ mb_strtoupper('Invernadero – ' . ($zonas->activa()?->cultivo ?? 'sin zona')) }}</p>
        <h1>{{ $titulo }}</h1>
        <p>{{ $descripcion }}</p>
    </div>

    @if ($insignia)
        <x-inv.insignia :icono="$insignia['icono']" :tono="$insignia['tono'] ?? 'ok'">{{ $insignia['texto'] }}</x-inv.insignia>
    @endif

    @if ($acciones)
        <x-filament::actions :actions="$acciones" />
    @endif
</header>
