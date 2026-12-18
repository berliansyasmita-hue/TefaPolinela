<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Enums\UserRole;
use App\Http\Middleware\AdminIpWhitelist;
use App\Http\Middleware\AdminLoginRateLimit;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets;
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
        // Path panel diambil dari config (bisa diubah via .env ADMIN_PANEL_PATH)
        $panelPath = config('admin.panel_path', 'admin');

        return $panel
            ->default()
            ->id('admin')
            ->path($panelPath)
            ->login()
            ->colors([
                'primary' => Color::Amber,
            ])
            // ──────────────────────────────────────────────
            // KEAMANAN: Paksa HTTPS di environment production
            // ──────────────────────────────────────────────
            ->spa(false)
            ->brandName('TEFA Polinela Admin')
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Pages\Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
                Widgets\AccountWidget::class,
                Widgets\FilamentInfoWidget::class,
            ])
            ->renderHook(
                \Filament\View\PanelsRenderHook::PAGE_START,
                fn (): string => view('filament.components.major-whatsapp-button')->render()
            )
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
                // KEAMANAN: IP Whitelist (aktifkan via .env ADMIN_IP_WHITELIST_ENABLED=true)
                AdminIpWhitelist::class,
                // KEAMANAN: Rate Limiter untuk brute force prevention
                AdminLoginRateLimit::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
