<?php

namespace App\Http\Controllers;

use App\Models\PengajuanIzin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Lampiran izin disimpan di disk privat; hanya yang berhak melihat pengajuan yang dapat mengunduhnya. */
class LampiranIzinController
{
    public function __invoke(Request $request, PengajuanIzin $izin): StreamedResponse
    {
        Gate::forUser($request->user())->authorize('lihat', $izin);
        abort_if($izin->lampiran === null || ! Storage::disk('local')->exists($izin->lampiran), 404);

        $ekstensi = strtolower(pathinfo($izin->lampiran, PATHINFO_EXTENSION));
        $tipe = ['pdf' => 'application/pdf', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg'][$ekstensi] ?? 'application/octet-stream';

        return Storage::disk('local')->response($izin->lampiran, 'lampiran-izin-'.$izin->id.'.'.$ekstensi, [
            'Content-Type' => $tipe,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
            'Content-Security-Policy' => "default-src 'none'; img-src 'self' data:; style-src 'unsafe-inline'",
        ], 'inline');
    }
}
