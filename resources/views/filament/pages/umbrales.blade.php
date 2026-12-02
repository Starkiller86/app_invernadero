<x-filament-panels::page>
    <div class="inv-pagina">
        <div class="inv-columnas inv-columnas-320">
            <form class="inv-tarjeta inv-umbrales" wire:submit="guardar" novalidate>
                <div class="inv-identidad">
                    <span class="inv-mosaico inv-mosaico-suave">@svg('inv-sprout')</span>
                    <div>
                        <h2>Jitomate</h2>
                        <small>Invernadero – Jitomate · Cultivo único</small>
                    </div>
                </div>

                <p>Ajusta los valores con los controles o escribe el límite exacto. Estos umbrales se utilizan en las alertas y la automatización.</p>

                {{ $this->form }}

                <div class="inv-acciones">
                    <x-filament::button type="submit" icon="inv-check">Guardar</x-filament::button>
                    <x-filament::button color="gray" icon="inv-rotate-ccw" wire:click="restablecer">Restablecer</x-filament::button>
                </div>

                <small>Último cambio: {{ $umbrales->autor }} · {{ $umbrales->fecha->translatedFormat('j M Y, H:i') }} h</small>
            </form>

            <aside class="inv-pila">
                <div class="inv-proposito">
                    <p class="inv-etiqueta">UN CULTIVO EN EQUILIBRIO</p>
                    @svg('inv-loto-umbrales', 'inv-dibujo')
                    <h2>Cada límite tiene un propósito.</h2>
                    <p>Tus sensores observan. Los umbrales ayudan al sistema a saber cuándo avisarte y cuándo actuar.</p>
                </div>

                <div class="inv-tarjeta inv-guia">
                    <h2>¿Qué cambia al guardar?</h2>
                    @foreach ([
                        ['bell', 'Alertas', 'Se evalúan nuevas lecturas con estos límites.'],
                        ['sliders-horizontal', 'Automatización', 'Riego y ventilación usan los valores del cultivo.'],
                        ['chart-no-axes-combined', 'Gráficas', 'La banda ideal se actualiza en el monitoreo.'],
                    ] as [$icono, $titulo, $texto])
                        <div class="inv-guia-punto">
                            @svg('inv-' . $icono)
                            <div>
                                <strong>{{ $titulo }}</strong>
                                <p>{{ $texto }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>

                <p class="inv-nota">Restablecer recupera los valores recomendados: 21–27 °C, 40–70 % y 15,000 lux. Guarda para aplicar.</p>
            </aside>
        </div>
    </div>
</x-filament-panels::page>
