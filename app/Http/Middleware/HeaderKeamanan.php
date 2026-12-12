<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan untuk semua respons web. CSP membatasi sumber ke alamat aplikasi sendiri tetapi tetap mengizinkan
 * skrip inline dan eval (diperlukan Alpine/Livewire/Filament); respons yang sudah menetapkan CSP sendiri (lampiran) tidak ditimpa.
 */
class HeaderKeamanan
{
    public function handle(Request $request, Closure $next): Response
    {
        $respons = $next($request);

        $tetap = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=(), usb=()',
            'Cross-Origin-Opener-Policy' => 'same-origin',
        ];
        foreach ($tetap as $nama => $nilai) {
            $respons->headers->set($nama, $nilai);
        }

        // Aplikasi ini tidak untuk dicari mesin pencari: tidak ada halaman publik, dan ini mencegah halaman sisipan terindeks.
        $respons->headers->set('X-Robots-Tag', 'noindex, nofollow, noarchive, nosnippet');

        if (! $respons->headers->has('Content-Security-Policy')) {
            $respons->headers->set('Content-Security-Policy', $this->csp());
        }

        if ($request->isSecure() && app()->isProduction()) {
            $respons->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $respons;
    }

    /**
     * Skrip inline dan eval tetap diperlukan Livewire/Alpine/Filament, tetapi semua sumber dibatasi ke 'self':
     * skrip, gambar, font, dan sambungan dari situs luar (iklan, pelacak, judi online) tidak akan dimuat.
     */
    private function csp(): string
    {
        $dasar = "frame-ancestors 'self'; base-uri 'self'; form-action 'self'; object-src 'none'";
        if (! config('keamanan.csp_ketat', true)) {
            return $dasar;
        }

        return "default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; style-src 'self' 'unsafe-inline'; "
            ."img-src 'self' data: blob:; font-src 'self' data:; connect-src 'self'; manifest-src 'self'; worker-src 'self'; "
            ."frame-src 'none'; media-src 'self'; ".$dasar;
    }
}
