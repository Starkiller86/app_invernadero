<x-filament-panels::page>
    <div class="inv-pagina">
        <div class="inv-rejilla-3">
            <x-inv.dato class="inv-tarjeta" etiqueta="Total" :valor="$alertas->count()" nota="Eventos registrados" />
            <x-inv.dato class="inv-tarjeta" etiqueta="Pendientes" :valor="$pendientes" :nota="$soloInformativas ? 'Informativas' : 'Requieren revisión'" />
            <x-inv.dato class="inv-tarjeta" etiqueta="Atendidas" :valor="$alertas->count() - $pendientes" nota="Revisadas por el equipo" />
        </div>

        <div class="inv-columnas inv-columnas-320">
            <x-filament::section heading="Línea de tiempo" :description="$periodo">
                <div>
                    <p class="inv-etiqueta">NIVEL</p>
                    <div class="inv-opciones">
                        <x-inv.opcion :activa="$this->nivel === null" wire:click="filtrarNivel(null)">Todas · {{ $alertas->count() }}</x-inv.opcion>
                        @foreach (\App\Enums\NivelAlerta::cases() as $opcion)
                            <x-inv.opcion :activa="$this->nivel === $opcion->value" wire:click="filtrarNivel('{{ $opcion->value }}')">
                                {{ $opcion->getLabel() }} · {{ $alertas->where('nivel', $opcion)->count() }}
                            </x-inv.opcion>
                        @endforeach
                    </div>
                </div>

                <div>
                    <p class="inv-etiqueta">ESTADO DE ATENCIÓN</p>
                    <div class="inv-opciones">
                        <x-inv.opcion :activa="$this->atendidas === null" wire:click="filtrarAtencion(null)">Todas</x-inv.opcion>
                        <x-inv.opcion :activa="$this->atendidas === false" wire:click="filtrarAtencion(false)">Pendientes · {{ $pendientes }}</x-inv.opcion>
                        <x-inv.opcion :activa="$this->atendidas === true" wire:click="filtrarAtencion(true)">Atendidas · {{ $alertas->count() - $pendientes }}</x-inv.opcion>
                    </div>
                </div>

                @if (! $hayLecturas)
                    <x-inv.sin-datos>No se reciben lecturas actuales del invernadero.</x-inv.sin-datos>
                @elseif ($todoEnRango)
                    <x-inv.aviso icono="circle-check" class="inv-aviso-compacto">
                        Todas las lecturas actuales del invernadero están en rango.
                    </x-inv.aviso>
                @else
                    <x-inv.aviso icono="triangle-alert" class="inv-aviso-compacto">
                        Hay lecturas actuales fuera de los límites configurados.
                    </x-inv.aviso>
                @endif

                <div>
                    @forelse ($visibles as $alerta)
                        <x-inv.evento :alerta="$alerta" wire:key="alerta-{{ $alerta->id }}">
                            <label class="inv-casilla">
                                <input
                                    type="checkbox"
                                    class="fi-checkbox-input"
                                    wire:key="casilla-{{ $alerta->id }}-{{ $alerta->atendida ? 1 : 0 }}"
                                    wire:change="marcar('{{ $alerta->id }}', $event.target.checked)"
                                    @checked($alerta->atendida)
                                    @disabled(! $puedeOperar)
                                />
                                {{ $alerta->atendida ? 'Atendida' : ($puedeOperar ? 'Marcar como atendida' : 'Pendiente') }}
                            </label>
                        </x-inv.evento>
                    @empty
                        <p class="inv-vacio">No hay eventos con estos filtros.</p>
                    @endforelse
                </div>

                <p class="inv-nota">Mostrando {{ $visibles->count() }} de {{ $alertas->count() }} eventos · Las alertas no se eliminan al atenderlas.</p>
            </x-filament::section>

            <aside class="inv-pila">
                <div class="inv-tarjeta inv-criticas">
                    <p class="inv-etiqueta">VISTA GUARDADA</p>
                    <h2>Críticas pendientes</h2>
                    <button type="button" wire:click="verCriticasPendientes">
                        <x-inv.insignia tono="neutro">Crítica + Pendiente · {{ $criticasPendientes->count() }}</x-inv.insignia>
                    </button>

                    @if ($criticasPendientes->isEmpty())
                        <div class="inv-criticas-vacio">
                            @svg('inv-loto-alertas', 'inv-dibujo')
                            <h3>Todo en equilibrio</h3>
                            <p>No hay alertas críticas pendientes de atender en tu invernadero.</p>
                        </div>
                    @else
                        @foreach ($criticasPendientes as $critica)
                            <div>
                                <strong>{{ $critica->titulo }}</strong>
                                <p>{{ \App\Support\Reloj::relativa($critica->fecha) }}</p>
                            </div>
                        @endforeach
                    @endif
                </div>

                <div class="inv-tarjeta inv-guia">
                    <h2>Cómo leer tus alertas</h2>
                    @foreach (\App\Enums\NivelAlerta::cases() as $opcion)
                        <div>
                            <x-inv.insignia :icono="$opcion->icono()" :tono="$opcion->tono()">{{ $opcion->getLabel() }}</x-inv.insignia>
                            <p>{{ $opcion->descripcion() }}</p>
                        </div>
                    @endforeach
                </div>

                <p class="inv-nota inv-con-icono">@svg('inv-refresh-cw') Actualizado hoy a las {{ $ahora->format('H:i') }} h</p>
            </aside>
        </div>
    </div>
</x-filament-panels::page>
