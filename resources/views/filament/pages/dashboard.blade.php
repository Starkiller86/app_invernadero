<x-filament-panels::page>
    <div class="inv-pagina" wire:poll.{{ $segundosDeSondeo }}s>
        <section class="inv-cultivo">
            <div>
                <h2>{{ $invernadero?->cultivo ?? 'Sin cultivo registrado' }}</h2>
                <strong>Rango ideal: {{ $sensores['temperatura_aire']->rango() }}</strong>
                <div class="inv-cultivo-nodo">
                    <x-inv.insignia :icono="$nodo->enLinea ? 'wifi' : 'wifi-off'" :tono="$nodo->enLinea ? 'ok' : 'neutro'">
                        Nodo ESP32 · {{ $nodo->enLinea ? 'En línea' : 'Fuera de línea' }}
                    </x-inv.insignia>
                    <span>
                        {{ $nodo->segundosDesdeConexion === null ? 'Sin conexiones registradas' : 'Última conexión hace ' . \App\Support\Reloj::transcurrido($nodo->segundosDesdeConexion) }}
                    </span>
                </div>
            </div>
            @svg('inv-loto', 'inv-dibujo')
        </section>

        <div class="inv-fila">
            <div class="inv-titulo">
                <h2>Condiciones actuales</h2>
                <p>{{ $ahora->translatedFormat('j M Y · H:i') }} h · {{ $disponibles }} {{ $disponibles === 1 ? 'sensor conectado' : 'sensores conectados' }}</p>
            </div>
            <x-inv.insignia icono="circle-check" :tono="$disponibles === 0 ? 'neutro' : ($enRango === $disponibles ? 'ok' : 'alerta')">
                {{ $disponibles === 0 ? \App\Data\Sensor::SIN_DATOS : "{$enRango} de {$disponibles} en rango" }}
            </x-inv.insignia>
        </div>

        <div class="inv-rejilla-3">
            @foreach ($sensores as $clave => $sensor)
                <article class="inv-tarjeta inv-sensor" wire:key="sensor-{{ $clave }}">
                    <div class="inv-fila">
                        <span class="inv-sensor-icono" style="color: {{ $sensor->color }}">@svg('inv-' . $sensor->icono)</span>
                        @if ($sensor->opcional)
                            <small>Opcional</small>
                        @endif
                        @if ($sensor->disponible())
                            <i class="inv-punto" aria-hidden="true"></i>
                        @endif
                    </div>
                    <h3>{{ $sensor->nombre }}</h3>
                    @if ($sensor->disponible())
                        <p class="inv-sensor-valor">{{ $sensor->formatear(conUnidad: false) }} <span>{{ $sensor->unidad }}</span></p>
                    @else
                        <x-inv.sin-datos :fecha="$sensor->fecha" />
                    @endif
                    <div class="inv-fila">
                        <x-inv.minigrafica :valores="$tendencias[$clave]" :color="$sensor->color" />
                        <small>{{ $sensor->cambioFormateado() }}</small>
                    </div>
                    @if (! $sensor->disponible())
                        <x-inv.insignia icono="wifi-off" tono="neutro">Sin lecturas recientes</x-inv.insignia>
                    @elseif ($sensor->estaEnRango())
                        <x-inv.insignia icono="check">En rango</x-inv.insignia>
                    @else
                        <x-inv.insignia icono="triangle-alert" tono="alerta">Fuera de rango</x-inv.insignia>
                    @endif
                    <small>{{ $sensor->etiquetaRango }}: {{ $sensor->rango() }}</small>
                </article>
            @endforeach
        </div>

        <p class="inv-nota">
            Cambio respecto a hace 1 h. La humedad del aire, la temperatura del suelo y el CO₂ son de monitoreo; no activan las reglas de los actuadores.
        </p>

        <x-filament::section heading="Últimas 24 horas" :description="$sensorElegido->nombre . ' · Promedio cada 15 minutos'">
            <x-slot name="afterHeader">@svg('inv-chart-no-axes-combined', 'inv-icono-suave')</x-slot>

            <div class="inv-opciones">
                @foreach ($graficables as $clave => $texto)
                    <x-inv.opcion :activa="$clave === $sensorElegido->clave" wire:click="graficar('{{ $clave }}')">{{ $texto }}</x-inv.opcion>
                @endforeach
            </div>

            @include('filament.partials.leyenda', ['sensores' => collect([$sensorElegido])])

            @unless ($hayGrafica)
                <x-inv.sin-datos>No hay lecturas en las últimas 24 horas.</x-inv.sin-datos>
            @endunless

            <div @class(['inv-grafica', 'hidden' => ! $hayGrafica])>
                @livewire(\App\Filament\Widgets\GraficaLecturas::class, [
                    'sensores' => [$sensorElegido->clave],
                    'desde' => $ahora->subDay()->toDateTimeString(),
                    'hasta' => $ahora->toDateTimeString(),
                ], key('grafica-' . $sensorElegido->clave . '-' . $tramoGrafica))
            </div>

            <p class="inv-nota">
                {{ $ahora->subDay()->translatedFormat('j M, H:i') }} → {{ $ahora->translatedFormat('j M, H:i') }} · Intervalos de 15 minutos.
            </p>
        </x-filament::section>

        <div class="inv-columnas inv-columnas-dashboard">
            <x-filament::section
                heading="Alertas recientes"
                :description="'Eventos históricos · ' . ($disponibles === 0 ? 'Sin lecturas actuales' : ($enRango === $disponibles ? 'Condiciones actuales en rango' : 'Hay condiciones fuera de rango'))"
            >
                @forelse ($alertas as $alerta)
                    <x-inv.evento :alerta="$alerta" wire:key="alerta-{{ $alerta->id }}" />
                @empty
                    <p class="inv-vacio">No hay alertas registradas.</p>
                @endforelse

                <a class="inv-enlace" href="{{ \App\Filament\Pages\Alertas::getUrl() }}">Ver todas las alertas →</a>
            </x-filament::section>

            <x-filament::section heading="Actuadores" description="Control rápido · Nodo ESP32">
                @if ($actuadores->isEmpty())
                    <x-inv.sin-datos />
                @endif

                @foreach ($actuadores as $actuador)
                    <div class="inv-control-rapido" wire:key="actuador-{{ $actuador->clave }}">
                        @svg('inv-' . $actuador->icono)
                        <div>
                            <strong>{{ $actuador->nombre }}</strong>
                            <small>{{ $actuador->estado }} · {{ $actuador->modo->getLabel() }}</small>
                        </div>
                        <x-inv.interruptor :actuador="$actuador" />
                    </div>
                @endforeach

                @if ($regla = $actuadores->firstWhere('modo', \App\Enums\ModoActuador::Automatico))
                    <div class="inv-regla">
                        <strong>Automatización activa</strong>
                        <p>{{ $regla->reglaTitulo }}</p>
                    </div>
                @endif

                <a class="inv-enlace" href="{{ \App\Filament\Pages\Actuadores::getUrl() }}">Abrir control de actuadores →</a>
            </x-filament::section>
        </div>
    </div>
</x-filament-panels::page>
