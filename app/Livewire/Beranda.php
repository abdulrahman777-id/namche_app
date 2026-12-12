<?php

namespace App\Livewire;

use App\Enums\Izin;
use App\Enums\Peran;
use App\Models\User;
use App\Services\Bk\LingkupBk;
use App\Services\Dashboard\LingkupDashboard;
use App\Services\Fonnte\VerifikasiNomor;
use App\Services\Izin\AntreanPersetujuan;
use App\Services\Pengumuman\AudiensPengumuman;
use App\Services\PenugasanService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.aplikasi')]
#[Title('Beranda')]
class Beranda extends Component
{
    public function render(PenugasanService $penugasan, AntreanPersetujuan $antrean, VerifikasiNomor $verifikasi, AudiensPengumuman $audiens, LingkupDashboard $lingkup, LingkupBk $lingkupBk): View
    {
        /** @var User $user */
        $user = auth()->user();

        $guruId = $penugasan->guruId($user);
        $punyaKelasWali = $penugasan->kelasWaliIds($user)->isNotEmpty();

        return view('livewire.beranda', [
            'user' => $user,
            'peran' => $user->getRoleNames(),
            'jumlahPersetujuan' => $antrean->jumlah($user),
            'pengumumanBaru' => $audiens->untuk($user)->where('created_at', '>=', now()->subDays(3))->count(),
            'nomorWaBelumVerifikasi' => $user->can(Izin::AjukanIzinHarian->value) && ! $verifikasi->terverifikasi($user),
            'menu' => [
                'izin' => ($user->can(Izin::AjukanIzinHarian->value) && $user->anak()->isNotEmpty()) || ($user->can(Izin::AjukanIzinPerJam->value) && $user->siswa !== null),
                'nomorWa' => $user->can(Izin::AjukanIzinHarian->value) && $user->anak()->isNotEmpty(),
                'presensiSaya' => $user->can(Izin::LihatPresensiTerbatas->value) && ($user->siswa !== null || $user->anak()->isNotEmpty()),
                'supervisi' => $user->hasAnyRole([Peran::SuperAdmin->value, Peran::KepalaSekolah->value]) || ($user->can(Izin::LihatJurnalSemua->value) && $penugasan->adalahWakaBidang($user, 'Kurikulum')) || $user->can(Izin::LihatPresensiSemua->value),
                'bk' => $lingkupBk->berhak($user),
                'dashboard' => $lingkup->untuk($user) !== null,
                'izinHarian' => $user->can(Izin::AjukanIzinHarian->value),
                'persetujuan' => $guruId !== null || $user->hasAnyRole([Peran::WaliKelas->value, Peran::Waka->value]),
                'sesi' => $guruId !== null && $user->can(Izin::IsiPresensiJurnal->value),
                'rekap' => $user->can(Izin::KoreksiPresensi->value) && ($punyaKelasWali || $user->hasRole(Peran::SuperAdmin->value)),
                'jurnal' => $user->hasAnyRole([Peran::SuperAdmin->value, Peran::KepalaSekolah->value])
                    || ($user->can(Izin::LihatJurnalSemua->value) && $penugasan->adalahWakaBidang($user, 'Kurikulum'))
                    || ($user->can(Izin::LihatJurnalKelas->value) && $punyaKelasWali),
            ],
        ]);
    }
}
