<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Dashboard;
use App\Support\Settings;
use Filament\Auth\Pages\Login;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Enums\ThemeMode;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        // Rose palette shifted one step darker so white text on primary passes AA (#BE185D at 600).
        $kiaRose = [
            50 => Color::Pink[50], 100 => Color::Pink[100], 200 => Color::Pink[200], 300 => Color::Pink[300],
            400 => Color::Pink[500], 500 => Color::Pink[600], 600 => Color::Pink[700], 700 => Color::Pink[800],
            800 => Color::Pink[900], 900 => Color::Pink[950], 950 => Color::Pink[950],
        ];

        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->passwordReset()
            ->profile(isSimple: false)
            ->brandName(fn () => config('app.name'))
            ->brandLogo(fn () => view('filament.brand'))
            ->brandLogoHeight('2.25rem')
            ->favicon(asset('favicon.svg'))
            ->colors([
                'primary' => $kiaRose,
                'gray' => Color::Mauve,
                'success' => Color::hex('#2F855A'),
                'warning' => Color::Amber,
                'danger' => Color::Red,
                'info' => Color::Sky,
            ])
            ->font('Plus Jakarta Sans Variable', provider: LocalFontProvider::class)
            ->defaultThemeMode(ThemeMode::Light)
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->maxContentWidth(Width::Full)
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('17rem')
            ->spa()
            ->unsavedChangesAlerts()
            ->databaseNotifications()
            ->navigationGroups([
                NavigationGroup::make('Data Pasien'),
                NavigationGroup::make('Pelayanan'),
                NavigationGroup::make('Bayi & Anak'),
                NavigationGroup::make('Rekam Medis'),
                NavigationGroup::make('Jadwal & Antrean'),
                NavigationGroup::make('Obat & Inventory'),
                NavigationGroup::make('Keuangan'),
                NavigationGroup::make('Laporan'),
                NavigationGroup::make('Manajemen User'),
                NavigationGroup::make('Pengaturan')->collapsed(),
            ])
            ->renderHook(
                PanelsRenderHook::SIMPLE_LAYOUT_START,
                fn () => view('filament.auth.cover'),
                scopes: [Login::class, \Filament\Auth\Pages\PasswordReset\RequestPasswordReset::class, \Filament\Auth\Pages\PasswordReset\ResetPassword::class],
            )
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([Dashboard::class])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([])
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
