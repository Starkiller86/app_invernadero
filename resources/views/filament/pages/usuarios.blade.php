<x-filament-panels::page>
    <div class="inv-pagina">
        @if ($rolPropio)
            <x-inv.aviso icono="shield-check" :titulo="'Tu sesión tiene permisos de ' . $rolPropio->getLabel()">
                {{ $rolPropio === \App\Enums\Rol::Administrador ? 'Puedes administrar el equipo y los accesos al Invernadero – Jitomate.' : $rolPropio->descripcion() }}
            </x-inv.aviso>
        @endif

        <x-filament::section heading="Equipo del invernadero" :description="$miembros->count() . ' usuarios activos · Acceso a una misma zona'">
            <div class="inv-equipo">
                <div class="inv-opciones">
                    <x-inv.opcion :activa="$this->rol === null" wire:click="filtrarRol(null)">Todos · {{ $miembros->count() }}</x-inv.opcion>
                    @foreach (\App\Enums\Rol::cases() as $opcion)
                        <x-inv.opcion :activa="$this->rol === $opcion->value" wire:click="filtrarRol('{{ $opcion->value }}')">
                            {{ $opcion->getLabel() }} · {{ $miembros->where('rol', $opcion)->count() }}
                        </x-inv.opcion>
                    @endforeach
                </div>

                {{ $this->table }}
            </div>

            <div class="inv-fila">
                <p class="inv-nota">Mostrando {{ $visibles }} de {{ $miembros->count() }} usuarios</p>
                <x-inv.insignia tono="neutro">Página 1 de 1</x-inv.insignia>
            </div>
        </x-filament::section>

        <div class="inv-titulo">
            <h2>Un rol para cada responsabilidad</h2>
            <p>Los permisos se aplican a toda la zona de Jitomate</p>
        </div>

        <div class="inv-rejilla-3">
            @foreach (\App\Enums\Rol::cases() as $opcion)
                <article class="inv-tarjeta inv-rol">
                    @svg('inv-' . $opcion->icono())
                    <h3>{{ $opcion->getLabel() }}</h3>
                    <p>{{ $opcion->descripcion() }}</p>
                </article>
            @endforeach
        </div>

        <p class="inv-nota inv-con-icono">@svg('inv-lock-keyhole') Tu cuenta está protegida para evitar que elimines tu propio acceso de administrador.</p>
    </div>
</x-filament-panels::page>
