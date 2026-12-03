@inject('invernadero', 'App\Contracts\Invernadero\InvernaderoRepository')

<header class="inv-encabezado">
    <div>
        <p class="inv-ceja">{{ mb_strtoupper('Invernadero – ' . ($invernadero->actual()?->cultivo ?? 'sin cultivo')) }}</p>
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
