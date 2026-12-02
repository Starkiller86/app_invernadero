<x-filament-panels::page>
    <div class="inv-pagina">
        <div class="inv-tarjeta inv-zona-resumen">
            <div class="inv-fila">
                <div class="inv-identidad">
                    <span class="inv-mosaico inv-mosaico-suave">@svg('inv-house')</span>
                    <div>
                        <h2>Invernadero – Jitomate</h2>
                        <small>UTEQ · Querétaro, México · Zona 01</small>
                    </div>
                </div>
                <x-inv.insignia :icono="$nodo->enLinea ? 'circle-check' : 'wifi-off'" :tono="$nodo->enLinea ? 'ok' : 'neutro'">
                    {{ $nodo->enLinea ? 'Sistema en línea' : 'Sistema fuera de línea' }}
                </x-inv.insignia>
            </div>
            <div class="inv-rejilla-3">
                <x-inv.dato etiqueta="Dispositivos" valor="1" nota="ESP32 conectado" />
                <x-inv.dato etiqueta="Sensores" :valor="$totalSensores" nota="Enviando datos" />
                <x-inv.dato etiqueta="Intervalo" :valor="$nodo->intervaloSegundos . ' s'" nota="Tiempo real" />
            </div>
        </div>

        <div class="inv-columnas inv-columnas-330">
            <x-filament::section heading="Nodo ESP32" :description="$nodo->nombre . ' · Unidad principal de monitoreo'">
                <x-slot name="afterHeader">
                    <x-inv.insignia :icono="$nodo->enLinea ? 'wifi' : 'wifi-off'" :tono="$nodo->enLinea ? 'ok' : 'neutro'">
                        {{ $nodo->enLinea ? 'En línea' : 'Fuera de línea' }}
                    </x-inv.insignia>
                </x-slot>

                <div class="inv-nodo">
                    <div class="inv-senal">
                        <div class="inv-senal-barras" aria-hidden="true">
                            @foreach ([12, 18, 24, 30, 35] as $alto)
                                <i @class(['inv-activa' => $loop->iteration <= $nodo->barrasSenal]) style="height: {{ $alto }}px"></i>
                            @endforeach
                        </div>
                        <strong>−{{ abs($nodo->senalDbm) }} dBm</strong>
                        <small>WiFi · Señal buena · {{ $nodo->barrasSenal }} de 5</small>
                    </div>
                    <dl>
                        <dt>Última conexión</dt>
                        <dd>Hace {{ $nodo->segundosDesdeConexion }} s</dd>
                        <dt>Red WiFi</dt>
                        <dd>{{ $nodo->redWifi }}</dd>
                        <dt>Firmware</dt>
                        <dd>{{ $nodo->firmware }}</dd>
                        <dt>Dirección local</dt>
                        <dd>{{ $nodo->direccionLocal }}</dd>
                    </dl>
                </div>

                <p class="inv-nota inv-con-icono">@svg('inv-check') Última verificación: hoy a las {{ $nodo->ultimaVerificacion->format('H:i') }} h · Sin errores</p>
            </x-filament::section>

            <x-filament::section heading="Ruta de tus datos" description="Conexión de extremo a extremo">
                @foreach ([
                    ['cpu', 'ESP32 · Conectado', "Lee los {$totalSensores} sensores"],
                    ['radio', 'MQTT · Conectado', 'Recibe y distribuye lecturas'],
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

                <p class="inv-nota">Tópico: {{ $nodo->topico }}</p>
            </x-filament::section>
        </div>

        <x-filament::section heading="Sensores del ESP32" :description="'Últimas lecturas · ' . $ahora->translatedFormat('j M Y, H:i') . ' h'">
            <x-slot name="afterHeader">
                <x-inv.insignia icono="circle-check">{{ $totalSensores }} en línea</x-inv.insignia>
            </x-slot>

            {{ $this->table }}

            <p class="inv-nota">Los valores coinciden con el Dashboard. La última lectura se recibió hace {{ $nodo->segundosDesdeConexion }} s.</p>
        </x-filament::section>

        <div class="inv-estados">
            <x-inv.insignia icono="wifi">En línea</x-inv.insignia>
            <x-inv.insignia icono="wifi-off" tono="neutro">Fuera de línea</x-inv.insignia>
            <p class="inv-nota">No hay dispositivos fuera de línea. Sin conexión, se conserva la última lectura con su hora.</p>
        </div>
    </div>
</x-filament-panels::page>
