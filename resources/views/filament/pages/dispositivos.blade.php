@php
    $sinDatos = \App\Data\Sensor::SIN_DATOS;
    $todosEnLinea = $nodos->isNotEmpty() && $enLinea === $nodos->count();
@endphp

<x-filament-panels::page>
    <div class="inv-pagina">
        <div class="inv-tarjeta inv-invernadero-resumen">
            <div class="inv-fila">
                <div class="inv-identidad">
                    <span class="inv-mosaico inv-mosaico-suave">@svg('inv-house')</span>
                    <div>
                        <h2>{{ $invernadero?->nombre ?? $sinDatos }}</h2>
                        <small>UTEQ · Querétaro, México · {{ $invernadero?->cultivo ?? 'Sin cultivo registrado' }}</small>
                    </div>
                </div>
                <x-inv.insignia :icono="$todosEnLinea ? 'circle-check' : 'wifi-off'" :tono="$todosEnLinea ? 'ok' : 'neutro'">
                    {{ $todosEnLinea ? 'Sistema en línea' : ($enLinea > 0 ? 'Conexión parcial' : 'Sistema fuera de línea') }}
                </x-inv.insignia>
            </div>
            <div class="inv-rejilla-3">
                <x-inv.dato etiqueta="Dispositivos" :valor="$nodos->count()" :nota="$enLinea . ' en línea'" />
                <x-inv.dato etiqueta="Sensores" :valor="$totalSensores" :nota="$sensoresActivos . ' enviando datos'" />
                <x-inv.dato etiqueta="Intervalo" :valor="$nodos->isEmpty() ? '—' : $nodo->intervaloSegundos . ' s'" nota="Entre lecturas" />
            </div>
        </div>

        <div class="inv-columnas inv-columnas-330">
            <div class="inv-pila">
                @forelse ($nodos as $dispositivo)
                    <x-filament::section
                        wire:key="nodo-{{ $loop->index }}"
                        heading="Nodo ESP32"
                        :description="$dispositivo->nombre . ($loop->first ? ' · Unidad principal de monitoreo' : '')"
                    >
                        <x-slot name="afterHeader">
                            <x-inv.insignia :icono="$dispositivo->enLinea ? 'wifi' : 'wifi-off'" :tono="$dispositivo->enLinea ? 'ok' : 'neutro'">
                                {{ $dispositivo->enLinea ? 'En línea' : 'Fuera de línea' }}
                            </x-inv.insignia>
                        </x-slot>

                        <div class="inv-nodo">
                            <div class="inv-senal">
                                <div class="inv-senal-barras" aria-hidden="true">
                                    @foreach ([12, 18, 24, 30, 35] as $alto)
                                        <i @class(['inv-activa' => $loop->iteration <= $dispositivo->barrasSenal]) style="height: {{ $alto }}px"></i>
                                    @endforeach
                                </div>
                                @if ($dispositivo->senalDbm === null)
                                    <strong class="inv-senal-vacia">{{ $sinDatos }}</strong>
                                    <small>WiFi · El nodo no informa su señal</small>
                                @else
                                    <strong>−{{ abs($dispositivo->senalDbm) }} dBm</strong>
                                    <small>WiFi · Señal buena · {{ $dispositivo->barrasSenal }} de 5</small>
                                @endif
                            </div>
                            <dl>
                                <dt>Última conexión</dt>
                                <dd>{{ $dispositivo->segundosDesdeConexion === null ? $sinDatos : 'Hace ' . \App\Support\Reloj::transcurrido($dispositivo->segundosDesdeConexion) }}</dd>
                                @if ($dispositivo->mac)
                                    <dt>MAC</dt>
                                    <dd>{{ $dispositivo->mac }}</dd>
                                    <dt>Estado</dt>
                                    <dd>{{ ucfirst($dispositivo->estado) }}</dd>
                                @endif
                                <dt>Red WiFi</dt>
                                <dd>{{ $dispositivo->redWifi ?? $sinDatos }}</dd>
                                <dt>Firmware</dt>
                                <dd>{{ $dispositivo->firmware ?? $sinDatos }}</dd>
                                <dt>Dirección local</dt>
                                <dd>{{ $dispositivo->direccionLocal ?? $sinDatos }}</dd>
                            </dl>
                        </div>

                        <p class="inv-nota inv-con-icono">
                            @svg($dispositivo->enLinea ? 'inv-check' : 'inv-info')
                            Última verificación: hoy a las {{ $dispositivo->ultimaVerificacion->format('H:i') }} h · {{ $dispositivo->enLinea ? 'Sin errores' : 'Sin conexión reciente' }}
                        </p>
                    </x-filament::section>
                @empty
                    <x-inv.sin-datos>No hay dispositivos registrados en el invernadero.</x-inv.sin-datos>
                @endforelse
            </div>

            <x-filament::section heading="Ruta de tus datos" description="Conexión de extremo a extremo">
                @foreach ([
                    ['cpu', 'ESP32 · ' . ($enLinea > 0 ? 'Conectado' : 'Sin conexión'), "Lee los {$totalSensores} sensores"],
                    ['radio', $nodo->protocolo . ($nodo->protocolo === 'HTTP' ? ' · Servidor FastAPI' : ' · Conectado'), 'Recibe y distribuye lecturas'],
                    ['database', 'Servidor + SQL · Conectado', 'Guarda el historial de forma segura'],
                ] as [$icono, $titulo, $texto])
                    <div class="inv-paso">
                        <span class="inv-mosaico inv-mosaico-suave">@svg('inv-' . $icono)</span>
                        <div>
                            <strong>{{ $titulo }}</strong>
                            <small>{{ $texto }}</small>
                        </div>
                    </div>
                @endforeach

                @if ($nodo->topico)
                    <p class="inv-nota">Tópico: {{ $nodo->topico }}</p>
                @else
                    <p class="inv-nota">Las lecturas llegan por POST /api/iot/lecturas.</p>
                @endif
            </x-filament::section>
        </div>

        <x-filament::section heading="Sensores del ESP32" :description="'Últimas lecturas · ' . $ahora->translatedFormat('j M Y, H:i') . ' h'">
            <x-slot name="afterHeader">
                <x-inv.insignia :icono="$sensoresActivos > 0 ? 'circle-check' : 'wifi-off'" :tono="$sensoresActivos > 0 ? 'ok' : 'neutro'">{{ $sensoresActivos }} en línea</x-inv.insignia>
            </x-slot>

            {{ $this->table }}

            <p class="inv-nota">Los valores coinciden con el Dashboard. Una lectura deja de ser actual tras 3 intervalos sin datos.</p>
        </x-filament::section>

        <div class="inv-estados">
            <x-inv.insignia icono="wifi">En línea</x-inv.insignia>
            <x-inv.insignia icono="wifi-off" tono="neutro">Fuera de línea</x-inv.insignia>
            <p class="inv-nota">
                {{ $todosEnLinea ? 'No hay dispositivos fuera de línea.' : 'Dispositivos fuera de línea: ' . ($nodos->count() - $enLinea) . '.' }}
                Sin conexión, se conserva la última lectura con su hora.
            </p>
        </div>
    </div>
</x-filament-panels::page>
