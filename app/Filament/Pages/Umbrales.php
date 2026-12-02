<?php

namespace App\Filament\Pages;

use App\Contracts\Invernadero\LecturasRepository;
use App\Contracts\Invernadero\UmbralesRepository;
use App\Data\Sensor;
use App\Data\Umbrales as UmbralesCultivo;
use App\Filament\Concerns\TieneEncabezado;
use App\Support\Simulados\Reloj;
use BackedEnum;
use Filament\Forms\Components\Slider;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\RawJs;

/**
 * @property-read Schema $form
 */
class Umbrales extends Page
{
    use TieneEncabezado;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    protected string $view = 'filament.pages.umbrales';

    protected static string|BackedEnum|null $navigationIcon = 'inv-sliders-vertical';

    protected static ?string $navigationLabel = 'Umbrales';

    protected static ?int $navigationSort = 5;

    protected static ?string $title = 'Umbrales del cultivo';

    protected ?string $subheading = 'Define el equilibrio ideal de tu Jitomate. Una configuración, todo conectado.';

    public function mount(): void
    {
        $this->llenar(app(UmbralesRepository::class)->actuales());
    }

    public function form(Schema $schema): Schema
    {
        $sensores = app(LecturasRepository::class)->sensores();

        return $schema
            ->statePath('data')
            ->components([
                $this->seccionRango('temperatura', 'Temperatura del aire', $sensores['temperatura_aire'], 10, 40, 0.5),
                $this->seccionRango('humedad', 'Humedad del suelo', $sensores['humedad_suelo'], 0, 100, 1)->icon('inv-droplets'),
                $this->seccion('Luz mínima', $sensores['luz'])
                    ->schema([
                        $this->campo('luzMinima', 'Valor mínimo', 'lux', 0, 50000)
                            ->mask(RawJs::make('$money($input, \'.\', \',\', 0)'))
                            ->stripCharacters(',')
                            ->afterStateUpdated(function (): void {
                                $luz = $this->numero('luzMinima');

                                if ($luz !== null) {
                                    $this->data['luz'] = min(max($luz, 0), 50000);
                                }
                            }),
                        $this->control('luz', 'Luz mínima', 'lux', 0, 50000, 500)
                            ->fillTrack([false, true])
                            ->afterStateUpdated(function (int|float $state): void {
                                $this->data['luzMinima'] = number_format($state);
                            }),
                    ]),
            ]);
    }

    public function guardar(): void
    {
        $datos = $this->form->getState();

        app(UmbralesRepository::class)->guardar(new UmbralesCultivo(
            (float) $datos['temperaturaMinima'],
            (float) $datos['temperaturaMaxima'],
            (float) $datos['humedadMinima'],
            (float) $datos['humedadMaxima'],
            (float) $datos['luzMinima'],
            auth()->user()->name,
            Reloj::ahora(),
        ));

        Notification::make()
            ->title('Umbrales guardados')
            ->body('Las alertas, la automatización y las gráficas ya usan estos valores.')
            ->success()
            ->send();
    }

    public function restablecer(): void
    {
        $this->llenar(app(UmbralesRepository::class)->recomendados());
        $this->resetValidation();

        Notification::make()
            ->title('Valores recomendados listos')
            ->body('Guarda para aplicarlos.')
            ->info()
            ->send();
    }

    protected function insignia(): ?array
    {
        $actuales = app(UmbralesRepository::class)->actuales();

        $sinCambios = $this->numero('temperaturaMinima') === $actuales->temperaturaMinima
            && $this->numero('temperaturaMaxima') === $actuales->temperaturaMaxima
            && $this->numero('humedadMinima') === $actuales->humedadMinima
            && $this->numero('humedadMaxima') === $actuales->humedadMaxima
            && $this->numero('luzMinima') === $actuales->luzMinima;

        return $sinCambios
            ? ['icono' => 'check', 'texto' => 'Configuración guardada']
            : ['icono' => 'info', 'texto' => 'Cambios sin guardar', 'tono' => 'neutro'];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return ['umbrales' => app(UmbralesRepository::class)->actuales()];
    }

    private function llenar(UmbralesCultivo $umbrales): void
    {
        $this->form->fill([
            'temperaturaMinima' => $umbrales->temperaturaMinima,
            'temperaturaMaxima' => $umbrales->temperaturaMaxima,
            'temperatura' => [$umbrales->temperaturaMinima, $umbrales->temperaturaMaxima],
            'humedadMinima' => $umbrales->humedadMinima,
            'humedadMaxima' => $umbrales->humedadMaxima,
            'humedad' => [$umbrales->humedadMinima, $umbrales->humedadMaxima],
            'luzMinima' => number_format($umbrales->luzMinima),
            'luz' => $umbrales->luzMinima,
        ]);
    }

    private function seccion(string $titulo, Sensor $sensor): Section
    {
        $estado = $sensor->estaEnRango() ? 'En rango' : 'Fuera de rango';

        return Section::make($titulo)
            ->icon("inv-{$sensor->icono}")
            ->description("Lectura actual: {$sensor->formatear()} · {$estado}");
    }

    private function seccionRango(string $grupo, string $titulo, Sensor $sensor, int $limiteInferior, int $limiteSuperior, float $paso): Section
    {
        $minimo = "{$grupo}Minima";
        $maximo = "{$grupo}Maxima";

        $sincronizarControl = function () use ($grupo, $minimo, $maximo, $limiteInferior, $limiteSuperior): void {
            $valorMinimo = $this->numero($minimo);
            $valorMaximo = $this->numero($maximo);

            if ($valorMinimo !== null && $valorMaximo !== null && $valorMinimo < $valorMaximo) {
                $this->data[$grupo] = [max($valorMinimo, $limiteInferior), min($valorMaximo, $limiteSuperior)];
            }
        };

        return $this->seccion($titulo, $sensor)
            ->extraAttributes(['class' => "inv-umbral-{$grupo}"])
            ->columns(['default' => 2])
            ->schema([
                $this->campo($minimo, 'Mínimo', $sensor->unidad, $limiteInferior, $limiteSuperior)
                    ->step($paso)
                    ->afterStateUpdated($sincronizarControl),
                $this->campo($maximo, 'Máximo', $sensor->unidad, $limiteInferior, $limiteSuperior)
                    ->step($paso)
                    ->gt($minimo)
                    ->afterStateUpdated($sincronizarControl),
                $this->control($grupo, $titulo, $sensor->unidad, $limiteInferior, $limiteSuperior, $paso)
                    ->fillTrack([false, true, false])
                    ->minDifference(1)
                    ->columnSpanFull()
                    ->afterStateUpdated(function (array $state) use ($minimo, $maximo): void {
                        [$this->data[$minimo], $this->data[$maximo]] = array_map(fn (int|float $valor): float => round($valor, 1), $state);
                    }),
            ]);
    }

    private function campo(string $nombre, string $etiqueta, string $unidad, int $limiteInferior, int $limiteSuperior): TextInput
    {
        $limites = number_format($limiteInferior).' y '.number_format($limiteSuperior)." {$unidad}";

        return TextInput::make($nombre)
            ->label($etiqueta)
            ->suffix($unidad, isInline: true)
            ->markAsRequired(false)
            ->required()
            ->numeric()
            ->minValue($limiteInferior)
            ->maxValue($limiteSuperior)
            ->validationMessages([
                'required' => 'Escribe un valor.',
                'numeric' => 'Escribe un número.',
                'min' => "Usa un valor entre {$limites}.",
                'max' => "Usa un valor entre {$limites}.",
                'gt' => 'El máximo debe ser mayor que el mínimo.',
            ])
            ->live(onBlur: true);
    }

    /**
     * El control solo refleja los campos de texto, que son los que se validan y guardan.
     */
    private function control(string $nombre, string $etiqueta, string $unidad, int $limiteInferior, int $limiteSuperior, float $paso): Slider
    {
        return Slider::make($nombre)
            ->label($etiqueta)
            ->hiddenLabel()
            ->range($limiteInferior, $limiteSuperior)
            ->step($paso)
            ->decimalPlaces(1)
            ->live()
            ->dehydrated(false)
            ->validatedWhenNotDehydrated(false)
            ->belowContent(Schema::between([
                Text::make(number_format($limiteInferior)." {$unidad}"),
                Text::make(number_format($limiteSuperior)." {$unidad}"),
            ]));
    }

    private function numero(string $campo): ?float
    {
        $valor = str_replace(',', '', (string) ($this->data[$campo] ?? ''));

        return is_numeric($valor) ? (float) $valor : null;
    }
}
