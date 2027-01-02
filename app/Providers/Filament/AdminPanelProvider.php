<?php

namespace App\Providers\Filament;

use App\Filament\Widgets\DemoFunnelChart;
use App\Filament\Widgets\PaymentMethodsChart;
use App\Filament\Widgets\RevenueTrendChart;
use App\Filament\Widgets\SaasOverviewWidget;
use App\Filament\Widgets\SchoolBarsRevenueChart;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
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
        $domain = trim((string) env('FILAMENT_DOMAIN', ''));
        $path = $domain !== ''
            ? ''
            : trim((string) env('FILAMENT_PATH', 'saas-admin'), '/');

        $configured = $panel
            ->default()
            ->id('admin')
            ->brandName('Mi Lonchera SaaS')
            ->brandLogo(fn () => view('filament.brand-logo'))
            ->brandLogoHeight('2.25rem')
            ->favicon('/landing/assets/logo.png')
            ->sidebarCollapsibleOnDesktop()
            ->path($path)
            ->login()
            ->colors([
                'primary' => Color::hex('#78BD4E'),
            ])
            ->navigationGroups([
                'Comercial & Colegios',
                'Operación & Finanzas',
                'Seguridad & Cumplimiento',
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                SaasOverviewWidget::class,
                RevenueTrendChart::class,
                PaymentMethodsChart::class,
                SchoolBarsRevenueChart::class,
                DemoFunnelChart::class,
            ])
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

        if ($domain !== '') {
            $configured->domain($domain);
        }

        return $configured;
    }
}
