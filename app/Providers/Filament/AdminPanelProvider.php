<?php

namespace App\Providers\Filament;

use App\Enums\Izin;
use App\Http\Middleware\HeaderKeamanan;
use App\Http\Middleware\PaksaGantiPassword;
use App\Http\Middleware\WajibkanMfaAdmin;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            // Autentikasi dua langkah wajib untuk semua akun panel (aplikasi autentikator + kode pemulihan).
            ->multiFactorAuthentication([AppAuthentication::make()->recoverable()], isRequired: true)
            ->multiFactorAuthenticationRequiredMiddlewareName(WajibkanMfaAdmin::class)
            ->brandName('SMAN 6 Yogyakarta')
            ->brandLogo(fn () => new HtmlString(
                '<span style="display:flex;align-items:center;gap:.6rem;font-weight:600;white-space:nowrap">'
                .'<img src="'.e(asset('images/logo-sman6.png')).'" alt="" style="height:2.4rem;width:auto">'
                .'<span>SMAN 6 Yogyakarta</span></span>'
            ))
            ->favicon(asset('icons/icon-192.png'))
            ->navigationItems([
                NavigationItem::make('Password Awal')
                    ->url(fn () => route('password-awal.cetak'), shouldOpenInNewTab: true)
                    ->icon(Heroicon::OutlinedPrinter)
                    ->group('Akun')
                    ->sort(1)
                    ->visible(fn () => auth()->user()?->can(Izin::KelolaAkun->value) ?? false),
            ])
            ->colors([
                'primary' => [
                    50 => '#ecfafd', 100 => '#d1f1f8', 200 => '#a6e3f0', 300 => '#74d0e3', 400 => '#4ab8d1',
                    500 => '#2b9db8', 600 => '#1d819b', 700 => '#176780', 800 => '#145268', 900 => '#124356', 950 => '#0b2b39',
                ],
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
                FilamentInfoWidget::class,
            ])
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
                HeaderKeamanan::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                PaksaGantiPassword::class,
            ]);
    }
}
