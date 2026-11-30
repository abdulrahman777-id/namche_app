<?php

namespace App\Services\Izin;

use App\Enums\PeranPenyetuju;
use App\Enums\StatusIzin;
use App\Models\PengajuanIzin;
use App\Models\PengajuanIzinJam;
use App\Models\PersetujuanIzin;

/**
 * Menghitung status pengajuan dari keputusan yang masuk.
 *
 * Izin harian: keputusan wali kelas (sakit/izin) atau Waka Kesiswaan (dispensasi) langsung menentukan.
 * Izin per jam: tiap jam butuh persetujuan guru pengajar; guru piket menyetujui sekali untuk semua jam.
 * - Satu penolakan membatalkan jam terkait (jam ditolak); penolakan guru piket menolak seluruh pengajuan.
 * - Pengajuan "disetujui" hanya bila persetujuan piket ada dan semua jam sudah diputuskan dengan minimal satu jam disetujui.
 */
class HitungStatusIzin
{
    public function jalankan(PengajuanIzin $izin): PengajuanIzin
    {
        $izin->loadMissing('persetujuan');

        if ($izin->jenis->harian()) {
            $keputusan = $izin->persetujuan
                ->whereIn('peran_penyetuju', [PeranPenyetuju::WaliKelas, PeranPenyetuju::WakaKesiswaan])
                ->sortByDesc('id')->first();

            return $this->simpan($izin, match ($keputusan?->keputusan) {
                PersetujuanIzin::DISETUJUI => StatusIzin::Disetujui,
                PersetujuanIzin::DITOLAK => StatusIzin::Ditolak,
                default => StatusIzin::Diajukan,
            });
        }

        $piket = $izin->persetujuan->firstWhere('peran_penyetuju', PeranPenyetuju::GuruPiket);
        $jamSemua = $izin->jam()->with('persetujuan')->get();

        foreach ($jamSemua as $jam) {
            $guru = $jam->persetujuan->firstWhere('peran_penyetuju', PeranPenyetuju::GuruPengajar);
            $status = match (true) {
                $guru?->keputusan === PersetujuanIzin::DITOLAK, $piket?->keputusan === PersetujuanIzin::DITOLAK => PengajuanIzinJam::DITOLAK,
                $guru?->keputusan === PersetujuanIzin::DISETUJUI && $piket?->keputusan === PersetujuanIzin::DISETUJUI => PengajuanIzinJam::DISETUJUI,
                default => PengajuanIzinJam::MENUNGGU,
            };
            if ($jam->status !== $status) {
                $jam->update(['status' => $status]);
            }
        }

        $jamSemua = $izin->jam()->get();
        $status = match (true) {
            $piket?->keputusan === PersetujuanIzin::DITOLAK => StatusIzin::Ditolak,
            $jamSemua->isNotEmpty() && $jamSemua->every(fn ($j) => $j->status === PengajuanIzinJam::DITOLAK) => StatusIzin::Ditolak,
            $piket === null || $jamSemua->contains('status', PengajuanIzinJam::MENUNGGU) => StatusIzin::Diajukan,
            $jamSemua->contains('status', PengajuanIzinJam::DISETUJUI) => StatusIzin::Disetujui,
            default => StatusIzin::Ditolak,
        };

        return $this->simpan($izin, $status);
    }

    private function simpan(PengajuanIzin $izin, StatusIzin $status): PengajuanIzin
    {
        $izin->forceFill([
            'status' => $status,
            'diputuskan_pada' => $status === StatusIzin::Diajukan ? null : ($izin->diputuskan_pada ?? now()),
        ])->save();

        return $izin;
    }
}
