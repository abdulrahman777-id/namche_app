<?php

namespace App\Http\Middleware;

use App\Actions\Akun\MasukAction;
use Closure;
use Filament\Auth\MultiFactor\Http\Middleware\EnsureMultiFactorAuthenticationIsEnabled;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Pembungkus middleware Filament: akun panel admin wajib menyiapkan autentikasi dua langkah sebelum memakai panel,
 * kecuali dimatikan lewat konfigurasi (dipakai pengujian otomatis).
 *
 * Sesi yang dibuat lewat /masuk (aplikasi guru) tidak pernah melewati tantangan kode autentikator, sehingga
 * pengguna diminta keluar lalu masuk ulang di halaman masuk panel.
 */
class WajibkanMfaAdmin
{
    public function __construct(private EnsureMultiFactorAuthenticationIsEnabled $filament) {}

    public function handle(Request $request, Closure $next): mixed
    {
        if (! config('sekolah.keamanan.wajib_2fa_admin', true)) {
            return $next($request);
        }

        if ($request->session()->get(MasukAction::PENANDA_SESI)) {
            Auth::guard(Filament::getAuthGuard())->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->to(Filament::getLoginUrl());
        }

        return $this->filament->handle($request, $next);
    }
}
