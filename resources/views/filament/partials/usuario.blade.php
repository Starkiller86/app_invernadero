@php
    $usuario = filament()->auth()->user();
    $rol = $usuario?->rolInvernadero();
@endphp

@if ($usuario)
    <div class="inv-usuario">
        @svg('inv-loto-lateral', 'inv-dibujo inv-usuario-loto')

        <div class="inv-usuario-datos">
            <span class="inv-avatar">{{ \App\Data\Miembro::iniciales($usuario->name) }}</span>
            <div>
                <strong>{{ $usuario->name }}</strong>
                <span>{{ $rol->getLabel() }}</span>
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
