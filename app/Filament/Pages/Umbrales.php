<?php

namespace App\Filament\Pages;

use App\Contracts\Invernadero\InvernaderoRepository;
use App\Contracts\Invernadero\LecturasRepository;
use App\Contracts\Invernadero\UmbralesRepository;
use App\Data\Sensor;
use App\Data\Umbrales as UmbralesCultivo;
use App\Filament\Concerns\TieneEncabezado;
use App\Support\Reloj;
use BackedEnum;
use Filament\Forms\Components\Slider;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\RawJs;
use Illuminate\Support\Facades\Gate;

/**
 * @property-read Schema $form
 */
class Umbrales extends Page
{
    use TieneEncabezado;

    private const int LUZ_MAXIMA = 100000;

    /**
     * Campos del formulario que corresponden a una propiedad de los umbrales.
     */
    private const array LIMITES = [
        'temperaturaMinima', 'temperaturaMaxima', 'humedadMinima', 'humedadMaxima', 'luzMinima',
        'luzMaxima', 'humedadAireMinima', 'humedadAireMaxima', 'co2Minimo', 'co2Maximo',
    ];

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
                        $this->campo('luzMinima', 'Valor mínimo', 'lux', 0, self::LUZ_MAXIMA)
                            ->mask(RawJs::make('$money($input, \'.\', \',\', 0)'))
                            ->stripCharacters(',')
                            ->afterStateUpdated(function (): void {
                                $luz = $this->numero('luzMinima');

                                if ($luz !== null) {
                                    $this->data['luz'] = min(max($luz, 0), self::LUZ_MAXIMA);
                                }
                            }),
                        $this->control('luz', 'Luz mínima', 'lux', 0, self::LUZ_MAXIMA, 500)
                            ->fillTrack([false, true])
                            ->afterStateUpdated(function (int|float $state): void {
                                $this->data['luzMinima'] = number_format($state);
                            }),
                        $this->campo('luzMaxima', 'Valor máximo (opcional)', 'lux', 0, self::LUZ_MAXIMA)
                            ->required(false)
                            ->mask(RawJs::make('$money($input, \'.\', \',\', 0)'))
                            ->stripCharacters(',')
                            ->gt('luzMinima'),
                    ]),
                $this->seccionRango('humedadAire', 'Humedad del aire', $sensores['humedad_aire'], 0, 100, 1)->icon('inv-droplets'),
                $this->seccionRango('co2', 'CO₂', $sensores['co2'], 0, 3000, 10),
            ])
            ->disabled(! Gate::allows('operar-invernadero'));
    }

    public function guardar(): void
    {
        Gate::authorize('operar-invernadero');

        if (app(InvernaderoRepository::class)->actual()?->cultivo === null) {
            Notification::make()->title('No hay un cultivo registrado')->warning()->send();

            return;
        }

        $datos = $this->form->getState();

        app(UmbralesRepository::class)->guardar(new UmbralesCultivo(
            (float) $datos['temperaturaMinima'],
            (float) $datos['temperaturaMaxima'],
            (float) $datos['humedadMinima'],
            (float) $datos['humedadMaxima'],
            (float) $datos['luzMinima'],
            auth()->user()->name,
            Reloj::ahora(),
            filled($datos['luzMaxima']) ? (float) $datos['luzMaxima'] : null,
            (float) $datos['humedadAireMinima'],
            (float) $datos['humedadAireMaxima'],
            (float) $datos['co2Minimo'],
            (float) $datos['co2Maximo'],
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

        $sinCambios = collect(self::LIMITES)->every(fn (string $limite): bool => $this->numero($limite) === $actuales->{$limite});

        return $sinCambios
            ? ['icono' => 'check', 'texto' => 'Configuración guardada']
            : ['icono' => 'info', 'texto' => 'Cambios sin guardar', 'tono' => 'neutro'];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $umbrales = app(UmbralesRepository::class);

        return [
            'umbrales' => $umbrales->actuales(),
            'recomendados' => $umbrales->recomendados(),
            'invernadero' => app(InvernaderoRepository::class)->actual(),
            'puedeOperar' => Gate::allows('operar-invernadero'),
        ];
    }

    private function llenar(UmbralesCultivo $umbrales): void
    {
        $this->form->fill([
            'temperaturaMinima' => $umbrales->temperaturaMinima,
            'temperaturaMaxima' => $umbrales->temperaturaMaxima,
            'temperatura' => [$umbrales->temperaturaMinima ?? 10, $umbrales->temperaturaMaxima ?? 40],
            'humedadMinima' => $umbrales->humedadMinima,
            'humedadMaxima' => $umbrales->humedadMaxima,
            'humedad' => [$umbrales->humedadMinima ?? 0, $umbrales->humedadMaxima ?? 100],
            'luzMinima' => $umbrales->luzMinima === null ? null : number_format($umbrales->luzMinima),
            'luz' => $umbrales->luzMinima ?? 0,
            'luzMaxima' => $umbrales->luzMaxima === null ? null : number_format($umbrales->luzMaxima),
            'humedadAireMinima' => $umbrales->humedadAireMinima,
            'humedadAireMaxima' => $umbrales->humedadAireMaxima,
            'humedadAire' => [$umbrales->humedadAireMinima ?? 0, $umbrales->humedadAireMaxima ?? 100],
            'co2Minimo' => $umbrales->co2Minimo,
            'co2Maximo' => $umbrales->co2Maximo,
            'co2' => [$umbrales->co2Minimo ?? 0, $umbrales->co2Maximo ?? 3000],
        ]);
    }

    private function seccion(string $titulo, Sensor $sensor): Section
    {
        $estado = match (true) {
            ! $sensor->disponible() => '',
            $sensor->estaEnRango() => ' · En rango',
            default => ' · Fuera de rango',
        };

        return Section::make($titulo)
            ->icon("inv-{$sensor->icono}")
            ->description("Lectura actual: {$sensor->formatear()}{$estado}");
    }

    private function seccionRango(string $grupo, string $titulo, Sensor $sensor, int $limiteInferior, int $limiteSuperior, float $paso): Section
    {
        [$minimo, $maximo] = $grupo === 'co2' ? ['co2Minimo', 'co2Maximo'] : ["{$grupo}Minima", "{$grupo}Maxima"];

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
