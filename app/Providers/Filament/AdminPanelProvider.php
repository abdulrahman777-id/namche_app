<?php

namespace App\Providers\Filament;

use App\Enums\Izin;
use App\Filament\AvatarProviders\InisialAvatarProvider;
use App\Http\Middleware\HeaderKeamanan;
use App\Http\Middleware\PaksaGantiPassword;
use App\Http\Middleware\WajibkanMfaAdmin;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Vite;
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
            // Palet dari logo (docs/TEMA.md): toska, daun, kunyit, saga. Harus sama dengan resources/css/app.css.
            ->colors([
                // Digeser satu tingkat lebih gelap dari palet aplikasi agar tombol utama berteks putih lolos kontras AA.
                'primary' => [
                    50 => '#ecfafd', 100 => '#d1f1f8', 200 => '#a6e3f0', 300 => '#74d0e3', 400 => '#2b9db8',
                    500 => '#1d819b', 600 => '#176780', 700 => '#145268', 800 => '#124356', 900 => '#0f384a', 950 => '#0b2b39',
                ],
                'success' => [
                    50 => '#effaf2', 100 => '#d7f2df', 200 => '#afe3c0', 300 => '#7fcf98', 400 => '#4fb672', 500 => '#2f9a5a',
                    600 => '#237d48', 700 => '#1d653b', 800 => '#195031', 900 => '#133d26', 950 => '#0a2415',
                ],
                'warning' => [
                    50 => '#fff8e8', 100 => '#feedc3', 200 => '#fcdb88', 300 => '#f9c552', 400 => '#f2ae2c', 500 => '#dc9212',
                    600 => '#b8730c', 700 => '#95580a', 800 => '#7a470d', 900 => '#5e370c', 950 => '#3a2005',
                ],
                'danger' => [
                    50 => '#fdf1ef', 100 => '#fbdcd6', 200 => '#f5b8ad', 300 => '#ec8d7e', 400 => '#e06554', 500 => '#d24a3b',
                    600 => '#b93a2c', 700 => '#992f25', 800 => '#7d2921', 900 => '#67251e', 950 => '#38100c',
                ],
            ])
            ->font('Plus Jakarta Sans', provider: LocalFontProvider::class)
            ->viteTheme('resources/css/filament/admin/theme.css')
            // Font di-host sendiri saat build (vite.config.js); tidak memuat font dari pihak ketiga.
            ->renderHook(PanelsRenderHook::HEAD_START, fn () => Vite::fonts())
            ->darkMode(false)
            ->defaultAvatarProvider(InisialAvatarProvider::class)
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverClusters(in: app_path('Filament/Clusters'), for: 'App\Filament\Clusters')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([])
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
