<?php

namespace App\Http\Controllers;

use App\Actions\Audit\CatatAudit;
use App\Models\User;
use App\Services\Dashboard\DasborKehadiran;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Halaman cetak rekap kehadiran; PDF dibuat lewat Cetak > Simpan sebagai PDF di peramban (tanpa pustaka tambahan). */
class CetakDashboardController
{
    public function __invoke(Request $request, DasborKehadiran $dasbor, CatatAudit $audit): Response
    {
        /** @var User $user */
        $user = $request->user();
        $data = $dasbor->ambil($user, $request->only(['periode', 'dari', 'sampai', 'tahun_ajaran_id', 'kelas_id']));
        abort_if($data === null, 403);

        $audit->jalankan('dashboard.cetak', null, null, ['dari' => $data['dari']->toDateString(), 'sampai' => $data['sampai']->toDateString()]);

        return response(view('cetak.dashboard-kehadiran', ['data' => $data, 'pencetak' => $user->name])->render())
            ->header('Cache-Control', 'private, no-store');
    }
}
