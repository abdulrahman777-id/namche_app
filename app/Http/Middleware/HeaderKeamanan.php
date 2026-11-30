<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan untuk semua respons web. CSP sengaja hanya memuat arahan yang tidak merusak Livewire/Filament
 * (Alpine memerlukan eval dan skrip inline); respons yang sudah menetapkan CSP sendiri (lampiran) tidak ditimpa.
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

        if (! $respons->headers->has('Content-Security-Policy')) {
            $respons->headers->set('Content-Security-Policy', "frame-ancestors 'self'; base-uri 'self'; form-action 'self'; object-src 'none'");
        }

        if ($request->isSecure() && app()->isProduction()) {
            $respons->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $respons;
    }
}
