<x-filament-panels::page>
    <div class="inv-pagina" wire:poll.{{ $nodo->intervaloSegundos }}s>
        <section class="inv-cultivo">
            <div>
                <h2>Jitomate</h2>
                <strong>Rango ideal: {{ $sensores['temperatura_aire']->rango() }}</strong>
                <div class="inv-cultivo-nodo">
                    <x-inv.insignia :icono="$nodo->enLinea ? 'wifi' : 'wifi-off'" :tono="$nodo->enLinea ? 'ok' : 'neutro'">
                        Nodo ESP32 · {{ $nodo->enLinea ? 'En línea' : 'Fuera de línea' }}
                    </x-inv.insignia>
                    <span>Última conexión hace {{ $nodo->segundosDesdeConexion }} s</span>
                </div>
            </div>
            @svg('inv-loto', 'inv-dibujo')
        </section>

        <div class="inv-fila">
            <div class="inv-titulo">
                <h2>Condiciones actuales</h2>
                <p>{{ $ahora->translatedFormat('j M Y · H:i') }} h · {{ $sensores->count() }} sensores conectados</p>
            </div>
            <x-inv.insignia icono="circle-check" :tono="$enRango === $sensores->count() ? 'ok' : 'alerta'">
                {{ $enRango }} de {{ $sensores->count() }} en rango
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
                        <i class="inv-punto" aria-hidden="true"></i>
                    </div>
                    <h3>{{ $sensor->nombre }}</h3>
                    <p class="inv-sensor-valor">{{ $sensor->formatear(conUnidad: false) }} <span>{{ $sensor->unidad }}</span></p>
                    <div class="inv-fila">
                        <x-inv.minigrafica :valores="$tendencias[$clave]" :color="$sensor->color" />
                        <small>{{ $sensor->cambioFormateado() }}</small>
                    </div>
                    @if ($sensor->estaEnRango())
                        <x-inv.insignia icono="check">En rango</x-inv.insignia>
                    @else
                        <x-inv.insignia icono="triangle-alert" tono="alerta">Fuera de rango</x-inv.insignia>
                    @endif
                    <small>{{ $sensor->etiquetaRango }}: {{ $sensor->rango() }}</small>
                </article>
            @endforeach
        </div>

        <p class="inv-nota">
            Cambio respecto a hace 1 h. Aire húmedo, temperatura de suelo y CO₂ usan referencias locales de monitoreo; no activan las reglas del cultivo.
        </p>

        <x-filament::section heading="Últimas 24 horas" :description="$sensorElegido->nombre . ' · Lecturas cada 15 minutos'">
            <x-slot name="afterHeader">@svg('inv-chart-no-axes-combined', 'inv-icono-suave')</x-slot>

            <div class="inv-opciones">
                @foreach ($graficables as $clave => $texto)
                    <x-inv.opcion :activa="$clave === $sensorElegido->clave" wire:click="graficar('{{ $clave }}')">{{ $texto }}</x-inv.opcion>
                @endforeach
            </div>

            @include('filament.partials.leyenda', ['sensores' => collect([$sensorElegido])])

            <div class="inv-grafica">
                @livewire(\App\Filament\Widgets\GraficaLecturas::class, [
                    'sensores' => [$sensorElegido->clave],
                    'desde' => $ahora->subDay()->toDateTimeString(),
                    'hasta' => $ahora->toDateTimeString(),
                ], key('grafica-' . $sensorElegido->clave))
            </div>

            <p class="inv-nota">
                {{ $ahora->subDay()->translatedFormat('j M, H:i') }} → {{ $ahora->translatedFormat('j M, H:i') }} · Intervalos de 15 minutos.
            </p>
        </x-filament::section>

        <div class="inv-columnas inv-columnas-dashboard">
            <x-filament::section
                heading="Alertas recientes"
                :description="'Eventos históricos · ' . ($enRango === $sensores->count() ? 'Condiciones actuales en rango' : 'Hay condiciones fuera de rango')"
            >
                @foreach ($alertas as $alerta)
                    <x-inv.evento :alerta="$alerta" wire:key="alerta-{{ $alerta->id }}" />
                @endforeach

                <a class="inv-enlace" href="{{ \App\Filament\Pages\Alertas::getUrl() }}">Ver todas las alertas →</a>
            </x-filament::section>

            <x-filament::section heading="Actuadores" description="Control rápido · Nodo ESP32">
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
