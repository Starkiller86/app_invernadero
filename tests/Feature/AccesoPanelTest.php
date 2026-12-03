<?php

namespace Tests\Feature;

use App\Filament\Pages\Auth\Login;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccesoPanelTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function paginas(): array
    {
        return [
            'dashboard' => ['dashboard', 'Dashboard en vivo'],
            'históricos' => ['historicos', 'Gráficas históricas'],
            'alertas' => ['alertas', 'Línea de tiempo'],
            'actuadores' => ['actuadores', 'Control de actuadores'],
            'umbrales' => ['umbrales', 'Umbrales del cultivo'],
            'dispositivos' => ['dispositivos', 'Invernadero y dispositivos'],
            'usuarios' => ['usuarios', 'Equipo del invernadero'],
        ];
    }

    #[DataProvider('paginas')]
    public function test_guest_is_redirected_to_login(string $pagina): void
    {
        $this->get(route("filament.admin.pages.{$pagina}"))
            ->assertRedirect(route('filament.admin.auth.login'));
    }

    #[DataProvider('paginas')]
    public function test_authenticated_user_can_open_page(string $pagina, string $titulo): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route("filament.admin.pages.{$pagina}"))
            ->assertOk()
            ->assertSee($titulo);
    }

    public function test_login_page_is_displayed_without_panel_footer(): void
    {
        $this->get(route('filament.admin.auth.login'))
            ->assertOk()
            ->assertSee('Tu invernadero, en equilibrio.')
            ->assertDontSee('Agricultura conectada');
    }

    public function test_seeded_demo_account_can_log_in(): void
    {
        $this->seed(DatabaseSeeder::class);

        Livewire::test(Login::class)
            ->fillForm(['email' => 'ana.villalobos@uteq.edu.mx', 'password' => 'invernadero'])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertRedirect(route('filament.admin.pages.dashboard'));

        $this->assertAuthenticatedAs(User::query()->firstWhere('email', 'ana.villalobos@uteq.edu.mx'));
    }

    public function test_login_rejects_wrong_password(): void
    {
        $usuario = User::factory()->create();

        Livewire::test(Login::class)
            ->fillForm(['email' => $usuario->email, 'password' => 'incorrecta'])
            ->call('authenticate')
            ->assertHasFormErrors(['email']);

        $this->assertGuest();
    }

    public function test_demo_account_is_not_seeded_in_production(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');

        $this->app->make(DatabaseSeeder::class)->run();

        $this->assertDatabaseCount('users', 0);
    }
}
