@inject('equipo', 'App\Contracts\Invernadero\EquipoRepository')

@php
    $usuario = filament()->auth()->user();
    $rol = $equipo->miembros()->firstWhere('correo', $usuario?->email)?->rol;
@endphp

@if ($usuario)
    <div class="inv-usuario">
        @svg('inv-loto-lateral', 'inv-dibujo inv-usuario-loto')

        <div class="inv-usuario-datos">
            <span class="inv-avatar">{{ \App\Data\Miembro::iniciales($usuario->name) }}</span>
            <div>
                <strong>{{ $usuario->name }}</strong>
                <span>{{ $rol?->getLabel() ?? 'Usuario' }}</span>
            </div>
        </div>

        <form method="post" action="{{ filament()->getLogoutUrl() }}">
            @csrf
            <button type="submit" class="inv-salir">
                @svg('inv-log-out')
                Cerrar sesión
            </button>
        </form>
    </div>
@endif
