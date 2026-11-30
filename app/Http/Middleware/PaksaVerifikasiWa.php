<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Fonnte\VerifikasiNomor;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Orang tua wajib memverifikasi nomor WhatsApp saat login pertama (FR-16), tetapi hanya bila
 * integrasi Fonnte siap dipakai — tanpa token, aplikasi tetap berjalan normal.
 */
class PaksaVerifikasiWa
{
    public function __construct(private VerifikasiNomor $verifikasi) {}

    public function handle(Request $request, Closure $next): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        if ($user && ! $request->routeIs('verifikasi.wa', 'password.ganti', 'keluar') && $this->verifikasi->wajibUntuk($user)) {
            return redirect()->route('verifikasi.wa');
        }

        return $next($request);
    }
}
