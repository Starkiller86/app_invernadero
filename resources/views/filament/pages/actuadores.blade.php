<x-filament-panels::page>
    <div class="inv-pagina" @if ($hayOrdenesEnviadas) wire:poll.5s @endif>
        <x-inv.aviso icono="shield-check" titulo="Control seguro, a tu ritmo">
            Para encender o apagar un equipo directamente, selecciona Manual. En Automático, se aplican las reglas del cultivo con cada lectura.
        </x-inv.aviso>

        @if ($actuadores->isEmpty())
            <x-inv.sin-datos>No hay actuadores registrados en el invernadero.</x-inv.sin-datos>
        @endif

        <div class="inv-rejilla-3">
            @foreach ($actuadores as $actuador)
                <article class="inv-tarjeta inv-actuador {{ $actuador->icono === 'droplets' ? 'inv-actuador-riego' : '' }}" wire:key="actuador-{{ $actuador->clave }}">
                    <div class="inv-fila">
                        <span class="inv-mosaico">@svg('inv-' . $actuador->icono)</span>
                        <x-inv.insignia :icono="$actuador->conectado ? 'wifi' : 'wifi-off'" :tono="$actuador->conectado ? 'ok' : 'neutro'">
                            {{ $actuador->conectado ? 'Conectado' : 'Sin conexión' }}
                        </x-inv.insignia>
                    </div>

                    <div>
                        <h2>{{ $actuador->nombre }}</h2>
                        <small>{{ $actuador->tipo }}</small>
                    </div>

                    <div>
                        <p class="inv-etiqueta">MODO DE OPERACIÓN</p>
                        <div class="inv-opciones">
                            @foreach (\App\Enums\ModoActuador::cases() as $modo)
                                <x-inv.opcion
                                    :activa="$actuador->modo === $modo"
                                    :disabled="! $puedeOperar"
                                    wire:click="cambiarModo('{{ $actuador->clave }}', '{{ $modo->value }}')"
                                >
                                    {{ $modo->getLabel() }}
                                </x-inv.opcion>
                            @endforeach
                        </div>
                    </div>

                    <div class="inv-fila">
                        <div>
                            <small>ESTADO ACTUAL</small>
                            <p class="inv-actuador-estado">{{ $actuador->estado }}</p>
                        </div>
                        <x-inv.interruptor :actuador="$actuador" class="inv-interruptor-grande" />
                    </div>

                    <div>
                        <strong class="inv-actuador-lectura">{{ $actuador->lectura }}</strong>
                        <small>{{ $actuador->nota }}</small>
                    </div>

                    <div class="inv-regla">
                        <strong>{{ $actuador->reglaTitulo }}</strong>
                        <p>{{ $actuador->reglaDetalle }}</p>
                    </div>
                </article>
            @endforeach
        </div>

        <x-filament::section heading="Historial de acciones" description="Quién hizo qué y cuándo · Hora de Querétaro">
            <x-slot name="afterHeader">
                <x-inv.insignia tono="neutro">Últimos {{ $eventosVisibles }} eventos</x-inv.insignia>
            </x-slot>

            {{ $this->table }}

            <p class="inv-nota">Las acciones se confirman con la respuesta del ESP32 y se guardan en el historial.</p>
        </x-filament::section>

        <div class="inv-tarjeta inv-acceso-umbrales">
            @svg('inv-sliders-vertical')
            <div>
                <strong>Las reglas empiezan en tu cultivo</strong>
                <small>Revisa temperatura, humedad de suelo y luz en Umbrales del cultivo.</small>
            </div>
            <a class="inv-enlace" href="{{ \App\Filament\Pages\Umbrales::getUrl() }}">Ir a Umbrales →</a>
        </div>
    </div>
</x-filament-panels::page>
