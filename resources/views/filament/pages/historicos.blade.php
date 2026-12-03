<x-filament-panels::page>
    <div class="inv-pagina">
        <x-filament::section heading="Explorar lecturas" description="Selecciona los sensores que quieres comparar">
            <div class="inv-opciones">
                @foreach ($sensores as $clave => $sensor)
                    <x-inv.opcion :activa="$elegidos->has($clave)" wire:click="alternarSensor('{{ $clave }}')" wire:key="opcion-{{ $clave }}">
                        {{ $elegidos->has($clave) ? '✓ ' : '' }}{{ $sensor->nombre }} · {{ $sensor->unidad }}
                    </x-inv.opcion>
                @endforeach
            </div>

            <div class="inv-filtros">
                <div>
                    <p class="inv-etiqueta">PERIODO</p>
                    <div class="inv-opciones">
                        @foreach ($periodos as $clave => $texto)
                            <x-inv.opcion :activa="$this->periodo === $clave" wire:click="elegirPeriodo('{{ $clave }}')">{{ $texto }}</x-inv.opcion>
                        @endforeach
                    </div>
                </div>
                <div>
                    <p class="inv-etiqueta">AGRUPAR POR</p>
                    <div class="inv-opciones">
                        <x-inv.opcion :activa="$this->agrupar === 'hora'" wire:click="elegirAgrupacion('hora')">Hora</x-inv.opcion>
                        <x-inv.opcion :activa="$this->agrupar === 'dia'" wire:click="elegirAgrupacion('dia')">Día</x-inv.opcion>
                    </div>
                </div>
            </div>

            @if ($this->periodo === 'personalizado')
                <div class="inv-fechas">
                    @foreach (['fechaDesde' => 'Desde', 'fechaHasta' => 'Hasta'] as $propiedad => $texto)
                        <label>
                            <span class="inv-etiqueta">{{ $texto }}</span>
                            <x-filament::input.wrapper>
                                <x-filament::input type="date" :min="$fechaMinima" :max="$fechaMaxima" wire:model.live="{{ $propiedad }}" />
                            </x-filament::input.wrapper>
                        </label>
                    @endforeach
                </div>
            @endif

            <p class="inv-nota inv-con-icono">@svg('inv-calendar-days') {{ $textoIntervalo }} · Hora de Querétaro</p>
        </x-filament::section>

        <x-filament::section
            :heading="($elegidos->count() > 1 ? \Illuminate\Support\Str::before($principal->nombre, ' del') : $principal->nombre) . ($this->periodo === 'hoy' ? ' a lo largo del día' : ' a lo largo del periodo')"
            :description="$elegidos->count() . ($elegidos->count() === 1 ? ' serie' : ' series') . ' · Misma unidad (' . $principal->unidad . ') · ' . $textoAgrupacion"
        >
            @include('filament.partials.leyenda', ['sensores' => $elegidos])

            @if ($totalRegistros === 0)
                <x-inv.sin-datos>No hay lecturas en este periodo.</x-inv.sin-datos>
            @endif

            <div @class(['inv-grafica', 'hidden' => $totalRegistros === 0])>
                @livewire(\App\Filament\Widgets\GraficaLecturas::class, [
                    'sensores' => $elegidos->keys()->all(),
                    'desde' => $desde->toDateTimeString(),
                    'hasta' => $hasta->toDateTimeString(),
                    'agrupar' => $agrupacionGrafica,
                ], key('grafica-' . md5($elegidos->keys()->implode('|') . $desde . $hasta . $agrupacionGrafica)))
            </div>

            <p class="inv-nota">{{ $textoIntervalo }} · Sin datos futuros.</p>

            <div class="inv-regla inv-con-icono">
                @svg('inv-info')
                <p>La banda y los límites corresponden a {{ mb_strtolower($principal->nombre) }}. Para comparar otras lecturas, cambia de grupo de unidades.</p>
            </div>
        </x-filament::section>

        <x-filament::section
            heading="Resumen del periodo"
            :description="$principal->nombre . ' · ' . ($this->periodo === 'hoy' ? 'Hoy, hasta las ' . $hasta->format('H:i') . ' h' : $textoIntervalo)"
        >
            @if ($resumen->total === 0)
                <x-inv.sin-datos>No hay lecturas de este sensor en el periodo.</x-inv.sin-datos>
            @else
            <div class="inv-rejilla-4">
                @php
                    $formatoHora = $this->periodo === 'hoy' ? 'H:i' : 'j M · H:i';
                @endphp

                <x-inv.dato etiqueta="Mínimo" :valor="$principal->formatear($resumen->minima->valor)" :nota="$resumen->minima->fecha->translatedFormat($formatoHora) . ' h'" />
                <x-inv.dato etiqueta="Máximo" :valor="$principal->formatear($resumen->maxima->valor)" :nota="$resumen->maxima->fecha->translatedFormat($formatoHora) . ' h'" />
                <x-inv.dato etiqueta="Promedio" :valor="$principal->formatear($resumen->promedio)" :nota="number_format($resumen->total) . ' lecturas'" />
                <x-inv.dato class="inv-dato-acento" etiqueta="Tiempo en rango" :valor="$resumen->porcentajeEnRango() . ' %'" :nota="$principal->etiquetaRango . ': ' . $principal->rango()" />
            </div>
            @endif
        </x-filament::section>

        <x-filament::section heading="Promedio diario" description="Una perspectiva de la última semana">
            <div class="inv-barras">
                @foreach ($promedios as $fecha => $valor)
                    <div @class(['inv-barra', 'inv-barra-hoy' => $loop->last])>
                        <span>{{ $valor === null ? '—' : $principal->formatear($valor, conUnidad: false) }}</span>
                        <i style="height: {{ round((100 * $valor) / $promedioMayor) }}px"></i>
                        <small>{{ \Carbon\CarbonImmutable::parse($fecha)->translatedFormat('j M') }}</small>
                    </div>
                @endforeach
            </div>

            <p class="inv-nota">
                {{ $principal->nombre }} · Base: 0 {{ $principal->unidad }} · Últimos 7 días. El {{ \Carbon\CarbonImmutable::parse($fechaMaxima)->translatedFormat('j M') }} incluye datos hasta las {{ \App\Support\Reloj::ahora()->format('H:i') }} h. Un guion indica que no hay información disponible.
            </p>
        </x-filament::section>

        <x-filament::section heading="Registro de lecturas" :description="$principal->nombre . ' · ' . number_format($resumen->total) . ' registros en el periodo'">
            <x-slot name="afterHeader">
                <x-inv.insignia tono="neutro">{{ number_format($totalRegistros) }} lecturas</x-inv.insignia>
            </x-slot>

            {{ $this->table }}
        </x-filament::section>
    </div>
</x-filament-panels::page>
