<?php

namespace App\Http\Controllers;

use App\Actions\Audit\CatatAudit;
use App\Models\PasswordAwal;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Daftar password awal per kelompok (kelas). Password hanya dapat ditampilkan SATU kali:
 * setelah halaman dibuat, catatan password awal dihapus. Cetak lewat peramban (Ctrl+P, simpan PDF).
 */
class CetakPasswordAwalController
{
    public function __invoke(Request $request, CatatAudit $audit): Response
    {
        // Halaman ini menghapus catatan setelah dibuka: tolak pemanggilan lintas-situs (mis. tautan/gambar dari situs lain).
        abort_if($request->headers->get('Sec-Fetch-Site') === 'cross-site', 403);

        $kueri = PasswordAwal::query()->with('user')->orderBy('kelompok')->orderBy('id');
        if ($request->filled('kelompok')) {
            $kueri->where('kelompok', $request->string('kelompok')->toString());
        }

        $daftar = $kueri->get();
        abort_if($daftar->isEmpty(), 404, 'Tidak ada password awal yang menunggu dicetak, atau sudah pernah diunduh.');

        $html = view('cetak.password-awal', ['kelompok' => $daftar->groupBy('kelompok')])->render();

        PasswordAwal::query()->whereIn('id', $daftar->pluck('id'))->delete();
        $audit->jalankan('password_awal.cetak', null, null, ['jumlah' => $daftar->count()]);

        return response($html)->header('Cache-Control', 'no-store, private');
    }
}
