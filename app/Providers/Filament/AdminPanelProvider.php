<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\Login;
use App\Http\Controllers\ElegirZonaController;
use Filament\Forms\View\FormsIconAlias;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Assets\Css;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Routing\Route;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route as RouteFacade;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('')
            ->login(Login::class)
            ->brandName('Invernadero Inteligente')
            ->brandLogo(fn (): View => view('filament.partials.logo'))
            ->brandLogoHeight('auto')
            ->colors([
                'primary' => Color::hex('#a2b447'),
                'danger' => Color::hex('#c4866d'),
            ])
            ->font('Inter')
            ->darkMode(false)
            ->maxContentWidth(Width::Full)
            ->sidebarWidth('232px')
            ->breadcrumbs(false)
            ->userMenu(false)
            ->icons([
                FormsIconAlias::COMPONENTS_TEXT_INPUT_ACTIONS_SHOW_PASSWORD => 'inv-eye',
            ])
            ->assets([
                Css::make('invernadero', resource_path('css/filament/invernadero.css')),
            ])
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): View => view('filament.partials.fuentes'))
            ->renderHook(PanelsRenderHook::SIDEBAR_NAV_START, fn (): View => view('filament.partials.zona'))
            ->renderHook(PanelsRenderHook::SIDEBAR_FOOTER, fn (): View => view('filament.partials.usuario'))
            ->renderHook(PanelsRenderHook::TOPBAR_START, fn (): View => view('filament.partials.ruta'))
            ->renderHook(PanelsRenderHook::TOPBAR_END, fn (): View => view('filament.partials.avisos'))
            ->renderHook(PanelsRenderHook::FOOTER, fn (): View => view('filament.partials.pie'))
            ->authenticatedRoutes(fn (): Route => RouteFacade::post('/zona', ElegirZonaController::class)->name('zona.elegir'))
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
