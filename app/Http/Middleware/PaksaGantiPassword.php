<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Pengguna dengan must_change_password hanya boleh membuka halaman ganti password dan keluar. */
class PaksaGantiPassword
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        if ($user && $user->must_change_password && ! $request->routeIs('password.ganti', 'keluar')) {
            return redirect()->route('password.ganti');
        }

        return $next($request);
    }
}
