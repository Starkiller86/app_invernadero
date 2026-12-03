<?php

namespace App\Filament\Pages;

use App\Contracts\Invernadero\EquipoRepository;
use App\Data\Miembro;
use App\Enums\Rol;
use App\Filament\Concerns\TieneEncabezado;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Components\Component;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;

class Usuarios extends Page implements HasTable
{
    use InteractsWithTable;
    use TieneEncabezado;

    #[Locked]
    public ?string $rol = null;

    protected string $view = 'filament.pages.usuarios';

    protected static string|BackedEnum|null $navigationIcon = 'inv-users';

    protected static ?string $navigationLabel = 'Usuarios';

    protected static ?int $navigationSort = 7;

    protected static ?string $title = 'Usuarios';

    protected ?string $subheading = 'Un equipo conectado, con el acceso que cada persona necesita.';

    public function filtrarRol(?string $rol): void
    {
        $this->rol = Rol::tryFrom((string) $rol)?->value;
        $this->flushCachedTableRecords();
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(fn (?string $search): Collection => $this->miembrosVisibles($search)->map(fn (Miembro $miembro): array => [
                'nombre' => $miembro->nombre,
                'correo' => $miembro->correo,
                'rol' => $miembro->rol,
                'esPropia' => $this->esPropia($miembro->correo),
            ]))
            ->searchable()
            ->searchPlaceholder('Buscar nombre o correo')
            ->columns([
                ViewColumn::make('nombre')->label('Nombre')->view('filament.tables.miembro'),
                TextColumn::make('correo')->label('Correo'),
                TextColumn::make('rol')
                    ->label('Rol')
                    ->badge()
                    ->color(fn (Rol $state): string => $state === Rol::Administrador ? 'primary' : 'gray'),
            ])
            ->recordActions([
                Action::make('editar')
                    ->label('Editar')
                    ->visible(fn (): bool => Gate::allows('administrar-usuarios'))
                    ->icon('inv-pencil')
                    ->modalHeading('Editar usuario')
                    ->modalSubmitActionLabel('Guardar')
                    ->fillForm(fn (array $record): array => [
                        'nombre' => $record['nombre'],
                        'correo' => $record['correo'],
                        'rol' => $record['rol'],
                    ])
                    ->schema(fn (array $record): array => $this->campos($record))
                    ->action(function (array $record, array $data): void {
                        app(EquipoRepository::class)->actualizar(
                            $record['__key'],
                            $data['nombre'],
                            $record['esPropia'] ? $record['correo'] : $data['correo'],
                            $record['esPropia'] ? $record['rol'] : $data['rol'],
                            $data['contrasena'] ?? null,
                        );

                        $this->confirmar('Usuario actualizado');
                    }),
                Action::make('eliminar')
                    ->label('Eliminar')
                    ->icon('inv-trash-2')
                    ->color('gray')
                    ->hidden(fn (array $record): bool => $record['esPropia'] || Gate::denies('administrar-usuarios'))
                    ->requiresConfirmation()
                    ->modalHeading(fn (array $record): string => "¿Eliminar a {$record['nombre']}?")
                    ->modalDescription('Perderá el acceso al invernadero.')
                    ->modalSubmitActionLabel('Eliminar')
                    ->action(function (array $record): void {
                        app(EquipoRepository::class)->eliminar($record['__key']);

                        $this->confirmar('Usuario eliminado');
                    }),
                Action::make('protegida')
                    ->label('Protegida')
                    ->icon('inv-lock-keyhole')
                    ->color('gray')
                    ->disabled()
                    ->visible(fn (array $record): bool => $record['esPropia']),
            ])
            ->recordActionsColumnLabel('Acciones')
            ->recordActionsAlignment('start')
            ->emptyStateHeading('No encontramos usuarios')
            ->emptyStateDescription('Prueba con otro nombre, correo o rol.')
            ->paginated(false);
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('agregar')
                ->label('Agregar usuario')
                ->visible(fn (): bool => Gate::allows('administrar-usuarios'))
                ->icon('inv-plus')
                ->modalHeading('Agregar usuario')
                ->modalDescription(app(EquipoRepository::class)->gestionaCuentas()
                    ? 'Podrá entrar con su correo y la contraseña que indiques.'
                    : 'Es un registro simulado: todavía no crea una cuenta de acceso.')
                ->modalSubmitActionLabel('Agregar')
                ->schema($this->campos())
                ->action(function (array $data): void {
                    app(EquipoRepository::class)->agregar($data['nombre'], $data['correo'], $data['rol'], $data['contrasena'] ?? null);

                    $this->confirmar('Usuario agregado');
                }),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $miembros = app(EquipoRepository::class)->miembros();

        return [
            'miembros' => $miembros,
            'visibles' => $this->miembrosVisibles($this->getTableSearch())->count(),
            'rolPropio' => auth()->user()->rolInvernadero(),
        ];
    }

    /**
     * @return Collection<string, Miembro>
     */
    private function miembrosVisibles(?string $busqueda): Collection
    {
        return app(EquipoRepository::class)->miembros()
            ->when($this->rol, fn (Collection $miembros): Collection => $miembros->where('rol', Rol::from($this->rol)))
            ->when(filled($busqueda), fn (Collection $miembros): Collection => $miembros->filter(
                fn (Miembro $miembro): bool => Str::contains(
                    Str::ascii("{$miembro->nombre} {$miembro->correo}"),
                    Str::ascii($busqueda),
                    ignoreCase: true,
                ),
            ));
    }

    /**
     * @param  array<string, mixed>|null  $registro
     * @return array<Component>
     */
    private function campos(?array $registro = null): array
    {
        $esPropia = $registro['esPropia'] ?? false;

        return [
            TextInput::make('nombre')
                ->label('Nombre')
                ->required()
                ->maxLength(80)
                ->validationMessages(['required' => 'Escribe el nombre.', 'max' => 'Usa 80 caracteres como máximo.']),
            TextInput::make('correo')
                ->label('Correo')
                ->email()
                ->required()
                ->maxLength(120)
                ->disabled($esPropia)
                ->rule(fn (): Closure => function (string $atributo, mixed $valor, Closure $fallar) use ($registro): void {
                    $id = isset($registro['__key']) ? (string) $registro['__key'] : null;

                    if (! app(EquipoRepository::class)->correoDisponible((string) $valor, $id)) {
                        $fallar('Ya existe un usuario con este correo.');
                    }
                })
                ->validationMessages([
                    'required' => 'Escribe el correo.',
                    'email' => 'Escribe un correo válido.',
                    'max' => 'Usa 120 caracteres como máximo.',
                ]),
            Select::make('rol')
                ->label('Rol')
                ->options(Rol::class)
                ->native(false)
                ->required()
                ->disabled($esPropia)
                ->validationMessages(['required' => 'Elige un rol.']),
            TextInput::make('contrasena')
                ->label($registro === null ? 'Contraseña' : 'Nueva contraseña (opcional)')
                ->password()
                ->revealable()
                ->autocomplete('new-password')
                ->visible(app(EquipoRepository::class)->gestionaCuentas())
                ->required($registro === null)
                ->minLength(8)
                ->maxLength(72)
                ->validationMessages([
                    'required' => 'Escribe una contraseña.',
                    'min' => 'Usa al menos 8 caracteres.',
                    'max' => 'Usa 72 caracteres como máximo.',
                ]),
        ];
    }

    private function esPropia(string $correo): bool
    {
        return $correo === auth()->user()->email;
    }

    private function confirmar(string $mensaje): void
    {
        $this->flushCachedTableRecords();

        Notification::make()->title($mensaje)->success()->send();
    }
}
