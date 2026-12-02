<?php

namespace Tests\Feature;

use App\Contracts\Invernadero\ActuadoresRepository;
use App\Contracts\Invernadero\AlertasRepository;
use App\Contracts\Invernadero\EquipoRepository;
use App\Contracts\Invernadero\UmbralesRepository;
use App\Enums\ModoActuador;
use App\Enums\Rol;
use App\Filament\Pages\Actuadores;
use App\Filament\Pages\Alertas;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\Historicos;
use App\Filament\Pages\Umbrales;
use App\Filament\Pages\Usuarios;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Pages\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class PantallasInvernaderoTest extends TestCase
{
    use RefreshDatabase;

    public function test_attending_an_alert_lowers_pending_count_and_refreshes_badges(): void
    {
        $this->abrirComoAna(Alertas::class)
            ->call('marcar', 'nodo-restablecido', true)
            ->assertDispatched('refresh-sidebar')
            ->assertDispatched('refresh-topbar');

        $this->assertSame(1, app(AlertasRepository::class)->pendientes());
        $this->assertSame('1', Alertas::getNavigationBadge());
    }

    public function test_alerts_are_filtered_by_level_and_attention(): void
    {
        $this->abrirComoAna(Alertas::class)
            ->call('filtrarNivel', 'info')
            ->call('filtrarAtencion', true)
            ->assertSee('Iluminación apagada manualmente')
            ->assertDontSee('Umbrales de Jitomate actualizados')
            ->assertDontSee('Temperatura del aire por encima del máximo');
    }

    public function test_reopened_critical_alert_is_reported_as_pending(): void
    {
        $this->abrirComoAna(Alertas::class)
            ->assertSee('Todo en equilibrio')
            ->call('marcar', 'suelo-seco', false)
            ->assertSee('Críticas pendientes: 1')
            ->assertDontSee('Todo en equilibrio');
    }

    public function test_switch_does_not_change_an_automatic_actuator(): void
    {
        $this->abrirComoAna(Dashboard::class)
            ->call('alternarActuador', 'riego')
            ->assertNotified('El ESP32 controla este equipo');

        $this->assertFalse(app(ActuadoresRepository::class)->todos()['riego']->encendido);
    }

    public function test_switch_turns_on_a_manual_actuator_and_records_it(): void
    {
        $this->abrirComoAna(Actuadores::class)
            ->call('cambiarModo', 'riego', 'manual')
            ->call('alternarActuador', 'riego')
            ->assertNotified('Riego: encendido');

        $actuadores = app(ActuadoresRepository::class);
        $ultimaAccion = $actuadores->historial(1)->first();

        $this->assertSame(ModoActuador::Manual, $actuadores->todos()['riego']->modo);
        $this->assertTrue($actuadores->todos()['riego']->encendido);
        $this->assertSame(['Riego', 'Encender', 'Usuario · Ana Villalobos'], [$ultimaAccion->actuador, $ultimaAccion->accion, $ultimaAccion->origen]);
    }

    public function test_thresholds_are_saved_and_used_by_the_automation_rule(): void
    {
        $this->abrirComoAna(Umbrales::class)
            ->fillForm(['temperaturaMinima' => 19, 'temperaturaMaxima' => 30.5, 'luzMinima' => '12,000'])
            ->assertSee('Cambios sin guardar')
            ->call('guardar')
            ->assertHasNoFormErrors()
            ->assertSee('Configuración guardada');

        $umbrales = app(UmbralesRepository::class)->actuales();

        $this->assertSame([19.0, 30.5, 12000.0], [$umbrales->temperaturaMinima, $umbrales->temperaturaMaxima, $umbrales->luzMinima]);
        $this->assertSame(
            'Ventilar si temperatura del aire > 30.5 °C',
            app(ActuadoresRepository::class)->todos()['ventilacion']->reglaTitulo,
        );
    }

    public function test_invalid_thresholds_are_rejected(): void
    {
        $this->abrirComoAna(Umbrales::class)
            ->fillForm(['temperaturaMinima' => 28, 'temperaturaMaxima' => 27, 'humedadMaxima' => 101, 'luzMinima' => null])
            ->call('guardar')
            ->assertHasFormErrors(['temperaturaMaxima' => 'gt', 'humedadMaxima' => 'max', 'luzMinima' => 'required']);

        $this->assertSame(21.0, app(UmbralesRepository::class)->actuales()->temperaturaMinima);
    }

    public function test_reset_fills_recommended_thresholds_without_saving(): void
    {
        $pagina = $this->abrirComoAna(Umbrales::class)
            ->fillForm(['temperaturaMaxima' => 30])
            ->call('guardar')
            ->call('restablecer')
            ->assertSee('Cambios sin guardar');

        $this->assertEquals(27, $pagina->get('data.temperaturaMaxima'));
        $this->assertSame(30.0, app(UmbralesRepository::class)->actuales()->temperaturaMaxima);
    }

    public function test_slider_updates_the_text_fields(): void
    {
        $pagina = $this->abrirComoAna(Umbrales::class)
            ->set('data.humedad', [35, 65])
            ->set('data.luz', 20000);

        $this->assertEquals([35, 65, '20,000'], [
            $pagina->get('data.humedadMinima'),
            $pagina->get('data.humedadMaxima'),
            $pagina->get('data.luzMinima'),
        ]);
    }

    public function test_slider_value_with_floating_point_noise_is_saved_rounded(): void
    {
        $this->abrirComoAna(Umbrales::class)
            ->set('data.temperatura', [21, 28.500000000000004])
            ->call('guardar')
            ->assertSee('Configuración guardada');

        $this->assertSame(28.5, app(UmbralesRepository::class)->actuales()->temperaturaMaxima);
    }

    public function test_own_account_cannot_be_deleted(): void
    {
        $this->abrirComoAna(Usuarios::class)
            ->assertActionHidden(TestAction::make('eliminar')->table('ana'))
            ->assertActionVisible(TestAction::make('eliminar')->table('luis'));
    }

    public function test_member_can_be_added_edited_and_deleted(): void
    {
        $equipo = app(EquipoRepository::class);

        $this->abrirComoAna(Usuarios::class)
            ->callAction('agregar', ['nombre' => 'Eva Ruiz', 'correo' => 'eva.ruiz@uteq.edu.mx', 'rol' => Rol::Operador->value])
            ->assertHasNoFormErrors()
            ->callAction(TestAction::make('editar')->table('luis'), ['nombre' => 'Luis M.', 'correo' => 'luis.mendoza@uteq.edu.mx', 'rol' => Rol::SoloLectura->value])
            ->assertHasNoFormErrors()
            ->callAction(TestAction::make('eliminar')->table('diego'));

        $this->assertTrue($equipo->miembros()->contains('correo', 'eva.ruiz@uteq.edu.mx'));
        $this->assertSame(['Luis M.', Rol::SoloLectura], [$equipo->miembros()['luis']->nombre, $equipo->miembros()['luis']->rol]);
        $this->assertFalse($equipo->miembros()->has('diego'));
    }

    public function test_member_email_must_be_unique(): void
    {
        $this->abrirComoAna(Usuarios::class)
            ->callAction('agregar', ['nombre' => 'Otro Luis', 'correo' => 'LUIS.mendoza@uteq.edu.mx', 'rol' => Rol::Operador->value])
            ->assertHasFormErrors(['correo']);

        $this->assertCount(4, app(EquipoRepository::class)->miembros());
    }

    public function test_members_are_filtered_by_role_and_search(): void
    {
        $this->abrirComoAna(Usuarios::class)
            ->searchTable('sofia')
            ->assertSee('Sofía López')
            ->assertDontSee('Luis Mendoza')
            ->searchTable('')
            ->call('filtrarRol', 'operador')
            ->assertSee('Diego Ramírez')
            ->assertDontSee('Sofía López');
    }

    public function test_history_summary_matches_the_readings_of_the_day(): void
    {
        $this->abrirComoAna(Historicos::class)
            ->assertSeeInOrder(['20.1 °C', '02:15 h', '29.1 °C', '10:15 h', '24.0 °C', '48 lecturas', '88 %'])
            ->assertSee('96 lecturas');
    }

    public function test_choosing_another_unit_starts_a_new_selection(): void
    {
        $this->abrirComoAna(Historicos::class)
            ->call('alternarSensor', 'humedad_aire')
            ->assertSet('sensoresElegidos', ['humedad_aire'])
            ->call('alternarSensor', 'humedad_suelo')
            ->assertSet('sensoresElegidos', ['humedad_aire', 'humedad_suelo'])
            ->call('alternarSensor', 'humedad_aire')
            ->assertSet('sensoresElegidos', ['humedad_suelo']);
    }

    public function test_custom_period_tolerates_invalid_dates(): void
    {
        $this->abrirComoAna(Historicos::class)
            ->call('elegirPeriodo', 'personalizado')
            ->set('fechaDesde', 'no-es-fecha')
            ->set('fechaHasta', '1999-01-01')
            ->assertOk()
            ->assertSee('24 sep 2026');
    }

    public function test_csv_contains_only_the_filtered_readings(): void
    {
        $pagina = $this->abrirComoAna(Historicos::class)
            ->call('alternarSensor', 'co2')
            ->callAction('exportar')
            ->assertFileDownloaded('lecturas-2026-10-23.csv');

        $filas = explode("\n", trim(base64_decode($pagina->effects['download']['content'])));

        $this->assertCount(49, $filas);
        $this->assertSame('"2026-10-23 12:00",CO₂,620,ppm,"En rango"', $filas[1]);
    }

    /**
     * @param  class-string<Page>  $pagina
     */
    private function abrirComoAna(string $pagina): Testable
    {
        $this->actingAs(User::factory()->create([
            'name' => 'Ana Villalobos',
            'email' => 'ana.villalobos@uteq.edu.mx',
        ]));

        return Livewire::test($pagina);
    }
}
