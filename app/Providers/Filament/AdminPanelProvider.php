<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\Login;
use Filament\Enums\ThemeMode;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('/')
            ->login(Login::class)
            ->font('Plus Jakarta Sans')
            ->defaultThemeMode(ThemeMode::Light)
            ->colors([
                // Ramp dibuat manual (bukan Color::hex) agar saturasi palet tidak naik jadi hijau neon.
                'primary' => [
                    50 => '#f3f6f4', 100 => '#e3ebe5', 200 => '#c8d8cc', 300 => '#a3bba9', 400 => '#77a160',
                    500 => '#618669', 600 => '#3f6b46', 700 => '#2f5435', 800 => '#1f3b24', 900 => '#0f2410', 950 => '#063104',
                ],
                'success' => [
                    50 => '#f4f8f1', 100 => '#e5eede', 200 => '#cbdcbd', 300 => '#abc796', 400 => '#8db476',
                    500 => '#77a160', 600 => '#5f8a4b', 700 => '#4a6f3b', 800 => '#3c5932', 900 => '#324a2b', 950 => '#18280f',
                ],
                'info' => [
                    50 => '#f2f6f8', 100 => '#e2eaef', 200 => '#c8d7e0', 300 => '#a2bccb', 400 => '#82a3b6',
                    500 => '#6b8fa3', 600 => '#557587', 700 => '#465f6e', 800 => '#3d505c', 900 => '#37464f', 950 => '#222c33',
                ],
                // Abu-abu netral bernuansa hijau: dipakai teks, garis, dan latar di mode terang maupun gelap.
                'gray' => [
                    50 => '#f6f7f2', 100 => '#eceee6', 200 => '#dcdfd3', 300 => '#c2c7b8', 400 => '#9ba393',
                    500 => '#77806f', 600 => '#5b6455', 700 => '#434b3f', 800 => '#2c342a', 900 => '#172016', 950 => '#0a120a',
                ],
            ])
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => view('filament.tema.gaya'))
            ->renderHook(
                PanelsRenderHook::SIMPLE_LAYOUT_START,
                fn () => view('filament.tema.login-panel'),
                scopes: Login::class,
            )
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
