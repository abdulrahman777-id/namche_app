<?php

namespace App\Http\Controllers;

use App\Models\IzinMengajar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Lampiran izin mengajar disimpan di disk privat; hanya pemohon dan penyetuju yang dapat membukanya. */
class LampiranIzinMengajarController
{
    public function __invoke(Request $request, IzinMengajar $izin): StreamedResponse
    {
        Gate::forUser($request->user())->authorize('lihat', $izin);
        abort_if($izin->lampiran === null || ! Storage::disk('local')->exists($izin->lampiran), 404);

        $ekstensi = strtolower(pathinfo($izin->lampiran, PATHINFO_EXTENSION));
        $tipe = ['pdf' => 'application/pdf', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg'][$ekstensi] ?? 'application/octet-stream';

        return Storage::disk('local')->response($izin->lampiran, 'lampiran-izin-mengajar-'.$izin->id.'.'.$ekstensi, [
            'Content-Type' => $tipe,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
            'Content-Security-Policy' => "default-src 'none'; img-src 'self' data:; style-src 'unsafe-inline'",
        ], 'inline');
    }
}
