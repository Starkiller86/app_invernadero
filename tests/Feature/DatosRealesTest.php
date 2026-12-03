<?php

namespace Tests\Feature;

use App\Contracts\Invernadero\AlertasRepository;
use App\Contracts\Invernadero\LecturasRepository;
use App\Filament\Pages\Actuadores;
use App\Filament\Pages\Alertas;
use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\Dispositivos;
use App\Filament\Pages\Historicos;
use App\Filament\Pages\Umbrales;
use App\Filament\Pages\Usuarios;
use App\Filament\Widgets\GraficaLecturas;
use App\Models\Invernadero\Actuador;
use App\Models\Invernadero\Alerta;
use App\Models\Invernadero\CambioModo;
use App\Models\Invernadero\ComandoActuador;
use App\Models\Invernadero\Dispositivo;
use App\Models\Invernadero\Lectura;
use App\Models\Invernadero\LecturaActual;
use App\Models\Invernadero\Magnitud;
use App\Models\Invernadero\Sensor;
use App\Models\Invernadero\Umbral;
use App\Models\Invernadero\Usuario;
use App\Models\Invernadero\Zona;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\ConDatosReales;
use Tests\TestCase;

class DatosRealesTest extends TestCase
{
    use ConDatosReales;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->activarDatosReales();
        $this->travelTo('2026-12-02 12:00:00');
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function paginas(): array
    {
        return array_map(
            fn (string $pagina): array => [$pagina],
            array_combine($paginas = ['dashboard', 'historicos', 'alertas', 'actuadores', 'umbrales', 'dispositivos', 'usuarios'], $paginas),
        );
    }

    #[DataProvider('paginas')]
    public function test_page_opens_without_any_data(string $pagina): void
    {
        $this->actingAs(Usuario::factory()->create())
            ->get(route("filament.admin.pages.{$pagina}"))
            ->assertOk()
            ->assertSee('No hay información disponible');
    }

    public function test_active_account_logs_in_with_its_email(): void
    {
        $usuario = Usuario::factory()->create(['password_hash' => 'secreta-123']);

        Livewire::test(Login::class)
            ->fillForm(['email' => $usuario->correo, 'password' => 'secreta-123', 'remember' => true])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertRedirect(route('filament.admin.pages.dashboard'));

        $this->assertAuthenticatedAs($usuario);
    }

    #[DataProvider('cuentasSinAcceso')]
    public function test_inactive_or_deleted_account_cannot_log_in(array $estado): void
    {
        $usuario = Usuario::factory()->create(['password_hash' => 'secreta-123']);
        $usuario->forceFill($estado)->save();

        Livewire::test(Login::class)
            ->fillForm(['email' => $usuario->correo, 'password' => 'secreta-123'])
            ->call('authenticate')
            ->assertHasFormErrors(['email']);

        $this->assertGuest();
    }

    /**
     * @return array<string, array{0: array<string, bool>}>
     */
    public static function cuentasSinAcceso(): array
    {
        return ['inactiva' => [['activo' => false]], 'eliminada' => [['eliminado' => true]]];
    }

    public function test_dashboard_shows_the_current_reading_with_its_thresholds(): void
    {
        $sensor = $this->sensorConLectura(29.5);
        Umbral::factory()->create(['cultivo_id' => $sensor->dispositivo->zona->cultivo_id, 'magnitud_id' => $sensor->magnitud_id]);
        Lectura::factory()->for($sensor)->create(['valor' => 27, 'fecha_hora' => now()->subHour()]);

        Livewire::test(Dashboard::class)
            ->assertSeeInOrder(['0 de 1 en rango', 'Temperatura del aire', '29.5', '2.5 °C', 'Fuera de rango', 'Ideal: 18–28 °C']);
    }

    public function test_old_reading_is_reported_as_unavailable_with_its_time(): void
    {
        $sensor = $this->sensorConLectura(24.3, minutos: 3);

        $temperatura = app(LecturasRepository::class)->sensores()['temperatura_aire'];

        $this->assertFalse($temperatura->disponible());
        Livewire::test(Dashboard::class)
            ->assertSeeInOrder(['Temperatura del aire', 'No hay información disponible', 'Última lectura: Hoy · 11:57 h'])
            ->assertDontSee('24.3');
        $this->assertSame(24.3, $sensor->lecturaActual->valor);
    }

    public function test_sensors_of_the_whole_greenhouse_are_averaged_by_magnitude(): void
    {
        $sensor = $this->sensorConLectura(24.2);
        $otro = $this->sensorEnOtraZona($sensor);
        LecturaActual::factory()->for($otro)->create(['valor' => 26.8]);
        Lectura::factory()->for($sensor)->create(['valor' => 20, 'fecha_hora' => '2026-12-02 10:01:00']);
        Lectura::factory()->for($sensor)->create(['valor' => 20, 'fecha_hora' => '2026-12-02 10:02:00']);
        Lectura::factory()->for($otro)->create(['valor' => 26, 'fecha_hora' => '2026-12-02 10:03:00']);

        $lecturas = app(LecturasRepository::class);
        $temperatura = $lecturas->sensores()['temperatura_aire'];

        $this->assertEqualsWithDelta(25.5, $temperatura->valor, 0.001);
        $this->assertSame([2, 2], [$temperatura->cantidad, $temperatura->enviando]);
        $this->assertSame(
            ['2026-12-02 10:00' => 23.0],
            $lecturas->series(['temperatura_aire'], now()->toImmutable()->startOfDay(), now()->toImmutable(), 'hora')['temperatura_aire']->all(),
        );
        Livewire::test(Dashboard::class)->assertSee('25.5')->assertDontSee('26.8');
        Livewire::test(Dispositivos::class)->assertSee('Promedio de 2 sensores')->assertSee($otro->dispositivo->nombre);
    }

    public function test_sensor_without_recent_readings_is_left_out_of_the_average(): void
    {
        $sensor = $this->sensorConLectura(24.2);
        LecturaActual::factory()->for($this->sensorEnOtraZona($sensor))->create(['valor' => 39, 'fecha_hora' => now()->subHour()]);

        $temperatura = app(LecturasRepository::class)->sensores()['temperatura_aire'];

        $this->assertSame(24.2, $temperatura->valor);
        $this->assertTrue($temperatura->disponible());
        $this->assertSame([2, 1], [$temperatura->cantidad, $temperatura->enviando]);
    }

    public function test_other_groups_data_is_not_visible(): void
    {
        $ajeno = LecturaActual::factory()->create(['valor' => 47.3])->sensor;
        $alerta = Alerta::factory()->for($ajeno)->create();
        $actuador = Actuador::factory()->for($ajeno->dispositivo)->create();
        $cuenta = Usuario::factory()->create(['nombre' => 'Persona Ajena']);
        $this->entrarConZona();

        Livewire::test(Dashboard::class)->assertDontSee('47.3');
        Livewire::test(Usuarios::class)->assertDontSee($cuenta->nombre);
        Livewire::test(Alertas::class)->call('marcar', "{$alerta->id}-{$alerta->id}", true);
        Livewire::test(Actuadores::class)->call('alternarActuador', (string) $actuador->id);

        $this->assertFalse($alerta->refresh()->atendida);
        $this->assertSame(0, ComandoActuador::query()->count());
    }

    public function test_actuators_of_every_zone_are_shown_together(): void
    {
        $actuador = $this->actuador();
        $zona = Zona::factory()->for($actuador->dispositivo->zona->grupo)->create(['nombre' => 'Zona Sur']);
        $otro = Actuador::factory()->for(Dispositivo::factory()->for($zona))->create(['nombre' => 'Extractor lateral']);

        Livewire::test(Actuadores::class)->assertSee($actuador->nombre)->assertSee($otro->nombre);
        $this->get(route('filament.admin.pages.actuadores'))->assertDontSee('Zona Sur');
    }

    public function test_alerts_of_the_same_magnitude_form_one_event(): void
    {
        $sensor = $this->sensorConLectura(30);
        $otro = $this->sensorEnOtraZona($sensor);
        $alertas = [
            Alerta::factory()->for($sensor)->create(['fecha_hora' => now()->subMinutes(2)]),
            Alerta::factory()->for($otro)->create(['fecha_hora' => now()->subMinute()]),
        ];

        $eventos = app(AlertasRepository::class)->todas();
        $this->assertCount(1, $eventos);

        Livewire::test(Alertas::class)->call('marcar', $eventos->first()->id, true);

        $this->assertTrue($alertas[0]->refresh()->atendida);
        $this->assertTrue($alertas[1]->refresh()->atendida);
    }

    public function test_history_summarizes_the_stored_readings(): void
    {
        $sensor = $this->sensorConLectura(26);
        Umbral::factory()->create(['cultivo_id' => $sensor->dispositivo->zona->cultivo_id, 'magnitud_id' => $sensor->magnitud_id]);

        foreach (['08:00' => 17.0, '09:00' => 24.0, '10:00' => 25.0, '11:00' => 26.0] as $hora => $valor) {
            Lectura::factory()->for($sensor)->create(['valor' => $valor, 'fecha_hora' => "2026-12-02 {$hora}:00"]);
        }

        Livewire::test(Historicos::class)
            ->assertSeeInOrder(['17.0 °C', '08:00 h', '26.0 °C', '11:00 h', '23.0 °C', '4 lecturas', '75 %']);
    }

    public function test_chart_leaves_a_gap_where_there_are_no_readings(): void
    {
        $sensor = $this->sensorConLectura(24);
        Lectura::factory()->for($sensor)->create(['valor' => 20, 'fecha_hora' => '2026-12-02 10:01:00']);
        Lectura::factory()->for($sensor)->create(['valor' => 22, 'fecha_hora' => '2026-12-02 10:14:00']);
        Lectura::factory()->for($sensor)->create(['valor' => 25, 'fecha_hora' => '2026-12-02 10:31:00']);

        $grafica = Livewire::test(GraficaLecturas::class, [
            'sensores' => ['temperatura_aire'],
            'desde' => '2026-12-02 00:00:00',
            'hasta' => '2026-12-02 12:00:00',
        ])->instance();
        $datos = (fn (): array => $this->getData())->call($grafica);

        $this->assertSame(['10:00', '10:15', '10:30'], $datos['labels']);
        $this->assertSame([21.0, null, 25.0], $datos['datasets'][0]['data']);
    }

    public function test_csv_exports_the_original_readings(): void
    {
        $sensor = $this->sensorConLectura(24);
        Lectura::factory()->for($sensor)->create(['valor' => 20.4, 'fecha_hora' => '2026-12-02 10:00:30']);
        Lectura::factory()->for($sensor)->create(['valor' => 20.6, 'fecha_hora' => '2026-12-02 10:01:00']);

        $pagina = Livewire::test(Historicos::class)
            ->callAction('exportar')
            ->assertFileDownloaded('lecturas-2026-12-02.csv');

        $filas = explode("\n", trim(base64_decode($pagina->effects['download']['content'])));

        $this->assertSame([
            '"2026-12-02 10:01","Temperatura del aire",20.6,°C,"En rango"',
            '"2026-12-02 10:00","Temperatura del aire",20.4,°C,"En rango"',
        ], array_slice($filas, 1));
    }

    public function test_consecutive_alerts_are_one_event_and_attended_together(): void
    {
        $sensor = $this->sensorConLectura(24);

        foreach (['09:00' => 29.0, '10:00' => 30.0, '10:10' => 34.0, '10:20' => 31.0] as $hora => $valor) {
            Alerta::factory()->for($sensor)->create(['valor' => $valor, 'nivel' => $valor > 33 ? 'critico' : 'alto', 'fecha_hora' => "2026-12-02 {$hora}:00"]);
        }

        $eventos = app(AlertasRepository::class)->todas();
        $this->assertSame(['2-4', '1-1'], $eventos->pluck('id')->all());
        $this->assertStringStartsWith('34 °C · Máximo 28 °C', $eventos[0]->detalle);
        $this->assertStringEndsWith('3 lecturas fuera de rango desde hoy · 10:00 h', $eventos[0]->detalle);

        Livewire::test(Alertas::class)->assertSee('Críticas pendientes: 1')->call('marcar', '2-4', true);

        $this->assertSame([2, 3, 4], Alerta::query()->where('atendida', true)->where('atendida_por', auth()->id())->pluck('id')->all());
        $this->assertSame(1, app(AlertasRepository::class)->pendientes());
    }

    public function test_manual_switch_queues_one_pending_order(): void
    {
        $actuador = $this->actuador();

        Livewire::test(Actuadores::class)
            ->call('alternarActuador', (string) $actuador->id)
            ->assertNotified('Bomba de prueba: orden enviada')
            ->call('alternarActuador', (string) $actuador->id)
            ->assertSee('Enviando…');

        $comando = ComandoActuador::query()->sole();
        $this->assertSame(
            ['encender', 'manual', 'pendiente', auth()->id(), $actuador->grupo_id],
            [$comando->accion, $comando->origen, $comando->estado, $comando->usuario_id, $comando->grupo_id],
        );
        $this->assertSame('apagado', $actuador->refresh()->estado);
    }

    public function test_unconfirmed_order_can_be_replaced_after_waiting(): void
    {
        $actuador = $this->actuador();
        $anterior = ComandoActuador::factory()->for($actuador)->create(['usuario_id' => auth()->id(), 'creado_en' => now()->subMinutes(3)]);

        Livewire::test(Actuadores::class)->call('alternarActuador', (string) $actuador->id);

        $this->assertSame('fallido', $anterior->refresh()->estado);
        $this->assertSame(1, ComandoActuador::query()->where('estado', 'pendiente')->count());
    }

    public function test_failed_turn_off_order_can_be_retried(): void
    {
        $actuador = $this->actuador(['estado' => 'error']);
        ComandoActuador::factory()->for($actuador)->create(['usuario_id' => auth()->id(), 'accion' => 'apagar', 'estado' => 'fallido', 'confirmado_en' => now()]);

        Livewire::test(Actuadores::class)->assertSee('Error')->call('alternarActuador', (string) $actuador->id);

        $this->assertSame('apagar', ComandoActuador::query()->where('estado', 'pendiente')->sole()->accion);
    }

    public function test_automatic_mode_is_recorded_and_blocks_the_switch(): void
    {
        $actuador = $this->actuador();

        Livewire::test(Actuadores::class)
            ->call('cambiarModo', (string) $actuador->id, 'automatico')
            ->assertSee('Modo automático')
            ->call('alternarActuador', (string) $actuador->id)
            ->assertNotified('El ESP32 controla este equipo');

        $this->assertSame('automatico', $actuador->refresh()->modo);
        $this->assertSame(auth()->id(), CambioModo::query()->sole()->usuario_id);
        $this->assertSame(0, ComandoActuador::query()->count());
    }

    public function test_viewer_cannot_operate_or_manage_accounts(): void
    {
        $actuador = $this->actuador(rol: 'visor');

        Livewire::test(Actuadores::class)->call('alternarActuador', (string) $actuador->id)->assertForbidden();
        Livewire::test(Actuadores::class)->call('cambiarModo', (string) $actuador->id, 'automatico')->assertForbidden();
        Livewire::test(Alertas::class)->call('marcar', '1-1', true)->assertForbidden();
        Livewire::test(Umbrales::class)->call('guardar')->assertForbidden();
        Livewire::test(Usuarios::class)->assertActionHidden('agregar');

        $this->assertSame(0, ComandoActuador::query()->count());
    }

    public function test_operator_operates_but_does_not_manage_accounts(): void
    {
        $actuador = $this->actuador(rol: 'operador');
        $otro = Usuario::factory()->for(auth()->user()->grupo)->create();

        Livewire::test(Actuadores::class)->call('alternarActuador', (string) $actuador->id)->assertOk();
        Livewire::test(Usuarios::class)
            ->assertActionHidden('agregar')
            ->assertActionHidden(TestAction::make('editar')->table((string) $otro->id))
            ->assertActionHidden(TestAction::make('eliminar')->table((string) $otro->id));

        $this->assertSame(1, ComandoActuador::query()->count());
    }

    public function test_thresholds_are_created_and_updated_for_the_crop(): void
    {
        ['zona' => $zona, 'usuario' => $usuario] = $this->entrarConZona();
        $temperatura = Magnitud::factory()->create();
        $suelo = Magnitud::factory()->humedadSuelo()->create();
        Umbral::factory()->create(['cultivo_id' => $zona->cultivo_id, 'magnitud_id' => $temperatura->id, 'creado_por' => null]);

        Livewire::test(Umbrales::class)
            ->call('restablecer')
            ->fillForm(['temperaturaMaxima' => 29.5])
            ->call('guardar')
            ->assertHasNoFormErrors()
            ->assertSee("Último cambio: {$usuario->nombre}");

        $this->assertDatabaseHas('umbral', ['magnitud_id' => $temperatura->id, 'minimo' => 18, 'maximo' => 29.5, 'editado_por' => $usuario->id], 'invernadero');
        $this->assertDatabaseHas('umbral', ['magnitud_id' => $suelo->id, 'minimo' => 65, 'maximo' => 85, 'grupo_id' => $zona->grupo_id], 'invernadero');
        $this->assertDatabaseCount('umbral', 2, 'invernadero');
    }

    public function test_admin_manages_accounts_without_deleting_rows(): void
    {
        ['usuario' => $admin] = $this->entrarConZona();
        $otro = Usuario::factory()->for($admin->grupo)->create();
        $datos = ['nombre' => 'Eva Ruiz', 'correo' => 'eva.ruiz@uteq.edu.mx', 'rol' => 'solo_lectura', 'contrasena' => 'clave-de-eva'];

        Livewire::test(Usuarios::class)
            ->callAction('agregar', $datos)
            ->assertHasNoFormErrors()
            ->callAction(TestAction::make('eliminar')->table((string) $otro->id))
            ->callAction('agregar', [...$datos, 'correo' => mb_strtoupper($otro->correo)])
            ->assertHasFormErrors(['correo']);

        $eva = Usuario::query()->firstWhere('correo', 'eva.ruiz@uteq.edu.mx');
        $this->assertSame(['visor', $admin->grupo_id], [$eva->rol, $eva->grupo_id]);
        $this->assertTrue(Hash::check('clave-de-eva', $eva->password_hash));
        $this->assertDatabaseHas('usuario', ['id' => $otro->id, 'eliminado' => true, 'editado_por' => $admin->id], 'invernadero');
    }

    public function test_connection_check_reports_an_offline_node_and_the_server(): void
    {
        ['dispositivo' => $dispositivo] = $this->entrarConZona();
        $dispositivo->update(['ultima_conexion' => now()->subMinutes(3)]);
        config(['invernadero.backend_url' => 'http://backend.test']);
        Http::preventStrayRequests();
        Http::fake(['backend.test/health' => Http::response(['status' => 'ok'])]);

        Livewire::test(Dispositivos::class)
            ->assertSee($dispositivo->mac)
            ->assertSee('Hace 3 min')
            ->callAction('comprobar')
            ->assertNotified('Hay nodos ESP32 sin conexión reciente');

        Http::assertSent(fn ($peticion): bool => $peticion->url() === 'http://backend.test/health');
    }

    public function test_unreachable_database_shows_a_friendly_page(): void
    {
        $this->actingAs(Usuario::factory()->make(['id' => 1, 'grupo_id' => 1]));
        config(['database.connections.invernadero' => ['driver' => 'pgsql', 'host' => '127.0.0.1', 'port' => 1, 'database' => 'x', 'username' => 'x', 'password' => 'x']]);
        app('db')->purge('invernadero');

        $this->get(route('filament.admin.pages.dashboard'))
            ->assertServiceUnavailable()
            ->assertSee('No hay información disponible');
    }

    public function test_command_assigns_a_password(): void
    {
        $usuario = Usuario::factory()->create();

        $this->artisan('invernadero:contrasena', ['correo' => $usuario->correo])
            ->expectsQuestion("Nueva contraseña para {$usuario->nombre}", 'otra-clave-1')
            ->assertSuccessful();

        $this->assertTrue(Hash::check('otra-clave-1', $usuario->refresh()->password_hash));
    }

    private function sensorConLectura(float $valor, int $minutos = 0): Sensor
    {
        ['dispositivo' => $dispositivo] = $this->entrarConZona();
        $sensor = Sensor::factory()->for($dispositivo)->create();
        LecturaActual::factory()->for($sensor)->create(['valor' => $valor, 'fecha_hora' => now()->subMinutes($minutos)]);

        return $sensor;
    }

    private function sensorEnOtraZona(Sensor $sensor): Sensor
    {
        $zona = Zona::factory()->for($sensor->dispositivo->zona->grupo)->create();

        return Sensor::factory()->for(Dispositivo::factory()->for($zona))->for($sensor->magnitud)->create();
    }

    /**
     * @param  array<string, mixed>  $estado
     */
    private function actuador(array $estado = [], string $rol = 'admin'): Actuador
    {
        ['dispositivo' => $dispositivo] = $this->entrarConZona($rol);

        return Actuador::factory()->for($dispositivo)->create($estado);
    }
}
