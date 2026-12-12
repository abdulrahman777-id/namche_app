<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Modul\AksesModul;
use App\Services\PengaturanSekolah;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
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
        // Catat waktu masuk dari semua pintu (aplikasi guru dan siswa, panel admin, panel pemantauan).
        Event::listen(Login::class, function (Login $peristiwa) {
            if ($peristiwa->user instanceof User) {
                $peristiwa->user->forceFill(['terakhir_login' => now()])->saveQuietly();
            }
        });

        // Di produksi semua URL dibuat https (di belakang Nginx + sertifikat).
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }
    }
}
