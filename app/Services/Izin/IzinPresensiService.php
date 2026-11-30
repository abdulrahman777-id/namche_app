<?php

namespace App\Services\Izin;

use App\Actions\Audit\CatatAudit;
use App\Enums\JenisIzin;
use App\Enums\StatusIzin;
use App\Enums\StatusPresensi;
use App\Models\PengajuanIzin;
use App\Models\PengajuanIzinJam;
use App\Models\Presensi;
use App\Models\SesiPembelajaran;
use Illuminate\Support\Facades\DB;

/** Menghubungkan izin yang disetujui dengan presensi (FR-10, FR-13, FR-14). */
class IzinPresensiService
{
    public function __construct(private CatatAudit $audit) {}

    /**
     * Status presensi awal dari izin yang disetujui untuk siswa-siswa pada sebuah sesi.
     * Dipakai saat guru membuka presensi: siswa berizin sudah terisi dan ditandai.
     *
     * @param  list<int>  $siswaIds
     * @return array<int, array{status: StatusPresensi, izin_id: int}> siswa_id => data
     */
    public function statusAwal(SesiPembelajaran $sesi, array $siswaIds): array
    {
        if ($siswaIds === []) {
            return [];
        }

        $tanggal = $sesi->tanggal->toDateString();
        $hasil = [];

        // Izin per jam untuk sesi ini (didahulukan karena paling spesifik).
        $perJam = PengajuanIzinJam::query()
            ->with('pengajuan')
            ->where('status', PengajuanIzinJam::DISETUJUI)
            ->where(fn ($q) => $q->where('sesi_id', $sesi->id)
                ->orWhere(fn ($w) => $w->where('jadwal_pelajaran_id', $sesi->jadwal_pelajaran_id)))
            ->whereHas('pengajuan', fn ($q) => $q->where('status', StatusIzin::Disetujui)
                ->whereIn('siswa_id', $siswaIds)->whereDate('tanggal_mulai', $tanggal))
            ->get();
        foreach ($perJam as $baris) {
            $hasil[(int) $baris->pengajuan->siswa_id] ??= ['status' => StatusPresensi::IzinTidakIkut, 'izin_id' => (int) $baris->pengajuan->id];
        }

        $harian = PengajuanIzin::query()
            ->where('status', StatusIzin::Disetujui)
            ->where('jenis', '!=', JenisIzin::PerJam->value)
            ->whereIn('siswa_id', $siswaIds)
            ->whereDate('tanggal_mulai', '<=', $tanggal)->whereDate('tanggal_selesai', '>=', $tanggal)
            ->get();
        foreach ($harian as $izin) {
            $hasil[(int) $izin->siswa_id] ??= ['status' => $izin->jenis->statusPresensi(), 'izin_id' => (int) $izin->id];
        }

        return $hasil;
    }

    /**
     * Setelah izin disetujui: presensi yang sudah terisi "alpa" pada tanggal/jam terkait diubah menjadi
     * status izin (izin susulan). Presensi hadir/terlambat tidak disentuh.
     *
     * @return int jumlah baris presensi yang diubah
     */
    public function terapkanKePresensiAda(PengajuanIzin $izin): int
    {
        if ($izin->status !== StatusIzin::Disetujui) {
            return 0;
        }

        $kueri = Presensi::query()->where('siswa_id', $izin->siswa_id)->where('status', StatusPresensi::Alpa->value);

        if ($izin->jenis->harian()) {
            $kueri->whereHas('sesi', fn ($q) => $q->whereDate('tanggal', '>=', $izin->tanggal_mulai->toDateString())
                ->whereDate('tanggal', '<=', $izin->tanggal_selesai->toDateString()));
        } else {
            $jadwalDisetujui = $izin->jam()->where('status', PengajuanIzinJam::DISETUJUI)->pluck('jadwal_pelajaran_id');
            $kueri->whereHas('sesi', fn ($q) => $q->whereDate('tanggal', $izin->tanggal_mulai->toDateString())
                ->whereIn('jadwal_pelajaran_id', $jadwalDisetujui));
        }

        $ids = $kueri->pluck('id');
        if ($ids->isEmpty()) {
            return 0;
        }

        DB::transaction(function () use ($ids, $izin) {
            Presensi::query()->whereIn('id', $ids)->update([
                'status' => $izin->jenis->statusPresensi()->value,
                'dari_izin_id' => $izin->id,
                'updated_at' => now(),
            ]);

            $this->audit->jalankan(
                'presensi.dari_izin',
                $izin,
                ['status' => StatusPresensi::Alpa->value],
                ['status' => $izin->jenis->statusPresensi()->value, 'jumlah' => $ids->count(), 'presensi_ids' => $ids->all()],
                'Izin disetujui: alpa diubah menjadi status izin',
                userId: null,
            );
        });

        return $ids->count();
    }
}
