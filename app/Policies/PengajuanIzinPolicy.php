<?php

namespace App\Policies;

use App\Enums\Izin;
use App\Enums\JenisIzin;
use App\Enums\StatusIzin;
use App\Models\PengajuanIzin;
use App\Models\User;
use App\Services\Izin\KelasSiswa;
use App\Services\Jadwal\GuruPiketService;
use App\Services\PenugasanService;

/**
 * Otorisasi perizinan berbasis penugasan:
 * - izin harian sakit/izin: wali kelas siswa; dispensasi: Waka Kesiswaan;
 * - izin per jam: guru pengajar tiap jam dan guru piket pada tanggal itu.
 */
class PengajuanIzinPolicy
{
    public function __construct(
        private PenugasanService $penugasan,
        private KelasSiswa $kelasSiswa,
        private GuruPiketService $piket,
    ) {}

    /** Pemilik pengajuan: siswa itu sendiri atau orang tuanya. */
    public function pemilik(User $user, PengajuanIzin $izin): bool
    {
        return (int) $izin->diajukan_oleh === $user->id
            || (int) $izin->siswa->user_id === $user->id
            || $izin->siswa->orangTua()->where('user_id', $user->id)->exists();
    }

    public function batalkan(User $user, PengajuanIzin $izin): bool
    {
        return $izin->status === StatusIzin::Diajukan && $this->pemilik($user, $izin);
    }

    /** Wali kelas memutuskan sakit/izin; Waka Kesiswaan memutuskan dispensasi. */
    public function putuskanHarian(User $user, PengajuanIzin $izin): bool
    {
        if (! $izin->jenis->harian()) {
            return false;
        }

        if ($izin->jenis === JenisIzin::Dispensasi) {
            return $user->can(Izin::SetujuiDispensasi->value) && $this->penugasan->adalahWakaBidang($user, 'Kesiswaan');
        }

        $kelasId = $this->kelasSiswa->kelasAktifId($izin->siswa);

        return $kelasId !== null
            && $user->can(Izin::SetujuiIzinHarian->value)
            && $this->penugasan->adalahWaliKelas($user, $kelasId);
    }

    /** Guru piket pada tanggal izin per jam menyetujui sekali untuk semua jam. */
    public function putuskanPiket(User $user, PengajuanIzin $izin): bool
    {
        if ($izin->jenis !== JenisIzin::PerJam || ! $user->can(Izin::SetujuiIzinPerJam->value)) {
            return false;
        }

        $guru = $user->guru;

        return $guru !== null && $this->piket->apakahPiket($guru, $izin->tanggal_mulai);
    }

    /** Siapa yang boleh melihat pengajuan (termasuk lampiran). */
    public function lihat(User $user, PengajuanIzin $izin): bool
    {
        if ($this->pemilik($user, $izin) || $user->can(Izin::LihatPresensiSemua->value)) {
            return true;
        }

        if ($this->putuskanHarian($user, $izin) || $this->putuskanPiket($user, $izin)) {
            return true;
        }

        $guruId = $this->penugasan->guruId($user);

        return $guruId !== null && $izin->jam()->where('guru_pengajar_id', $guruId)->exists();
    }
}
