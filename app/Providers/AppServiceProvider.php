<?php

namespace App\Providers;

use App\Services\Modul\AksesModul;
use App\Services\PengaturanSekolah;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(PengaturanSekolah::class);
        $this->app->scoped(AksesModul::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Di produksi semua URL dibuat https (di belakang Nginx + sertifikat).
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }
    }
}
