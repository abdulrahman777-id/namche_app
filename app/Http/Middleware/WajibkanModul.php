<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Modul\AksesModul;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Rute modul hanya terbuka bila modulnya menyala dan pengguna termasuk di dalamnya: `modul:presensi_jurnal`. */
class WajibkanModul
{
    public function __construct(private AksesModul $akses) {}

    public function handle(Request $request, Closure $next, string $kunci): Response
    {
        $user = $request->user();
        if (! $user instanceof User || ! $this->akses->punya($user, $kunci)) {
            $nama = $this->akses->definisi($kunci)->nama ?? $kunci;
            abort(403, "Modul {$nama} tidak tersedia untuk Anda atau sedang dinonaktifkan.");
        }

        return $next($request);
    }
}
