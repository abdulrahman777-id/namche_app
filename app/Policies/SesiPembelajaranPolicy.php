<?php

namespace App\Policies;

use App\Enums\Izin;
use App\Enums\Peran;
use App\Models\SesiPembelajaran;
use App\Models\User;
use App\Services\PenugasanService;

/** Otorisasi berbasis penugasan: guru aktual, wali kelas kelas itu, waka bidang Kurikulum. */
class SesiPembelajaranPolicy
{
    public function __construct(private PenugasanService $penugasan) {}

    /** Mengisi presensi dan jurnal: hanya guru yang mengajar sesi itu (guru aktual). */
    public function isi(User $user, SesiPembelajaran $sesi): bool
    {
        return $user->can(Izin::IsiPresensiJurnal->value)
            && $sesi->guruAktual->user_id === $user->id;
    }

    /** Koreksi presensi: wali kelas hanya kelasnya; Super Admin semua. */
    public function koreksi(User $user, SesiPembelajaran $sesi): bool
    {
        if (! $user->can(Izin::KoreksiPresensi->value)) {
            return false;
        }

        return $user->hasRole(Peran::SuperAdmin->value)
            || $this->penugasan->adalahWaliKelas($user, (int) $sesi->kelas_id);
    }

    /** Menugaskan guru pengganti: Super Admin, Admin/TU, atau Waka bidang Kurikulum. */
    public function tugaskanPengganti(User $user, SesiPembelajaran $sesi): bool
    {
        if (! $user->can(Izin::TugaskanGuruPengganti->value)) {
            return false;
        }

        return $user->hasAnyRole([Peran::SuperAdmin->value, Peran::AdminTu->value])
            || $this->penugasan->adalahWakaBidang($user, 'Kurikulum');
    }

    /** Melihat presensi sesi: guru aktual, wali kelas kelas itu, atau yang berhak melihat seluruh presensi. */
    public function lihat(User $user, SesiPembelajaran $sesi): bool
    {
        return $user->can(Izin::LihatPresensiSemua->value)
            || $sesi->guruAktual->user_id === $user->id
            || $this->penugasan->adalahWaliKelas($user, (int) $sesi->kelas_id);
    }
}
