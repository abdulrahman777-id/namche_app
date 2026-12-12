<?php

namespace App\Filament\Widgets;

use App\Enums\Izin;
use App\Enums\StatusPresensi;
use App\Filament\Widgets\Concerns\DataKelasAktif;
use App\Models\SesiPembelajaran;
use App\Services\Dashboard\LingkupDashboard;
use App\Services\Dashboard\RekapKehadiran;
use App\Services\Modul\AksesModul;
use App\Services\Modul\RegistriModul;
use Filament\Widgets\Widget;

/** Kehadiran siswa hari ini (semua kelas tahun ajaran aktif) dan kemajuan pengisian sesi oleh guru. */
class KehadiranHariIni extends Widget
{
    use DataKelasAktif;

    protected string $view = 'filament.widgets.kehadiran-hari-ini';

    protected int|string|array $columnSpan = 1;

    /** Dimuat bersama halaman (kueri ringan) agar tidak ada kotak kosong saat pertama dibuka. */
    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        return (bool) (auth()->user()?->can(Izin::DashboardSekolah->value) && app(AksesModul::class)->punyaSaya(RegistriModul::PRESENSI_JURNAL));
    }

    protected static ?int $sort = -9;

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $hariIni = now()->startOfDay();
        $total = app(RekapKehadiran::class)->total(app(RekapKehadiran::class)->perKelas($hariIni, $hariIni->copy(), $this->kelasAktifIds()));

        // Terisi = presensi dan kemajuan kelas tersimpan; selainnya (yang sudah lewat) jam kosong.
        $sesiHariIni = SesiPembelajaran::query()->whereDate('tanggal', $hariIni->toDateString())->whereIn('kelas_id', $this->kelasAktifIds());
        $jumlahSesi = (clone $sesiHariIni)->count();
        $terisi = (clone $sesiHariIni)->terisiLengkap()->count();

        $status = [];
        foreach ([
            [StatusPresensi::Hadir, 'daun'], [StatusPresensi::Terlambat, 'kunyit'], [StatusPresensi::Sakit, 'toska'],
            [StatusPresensi::Izin, 'toska'], [StatusPresensi::IzinTidakIkut, 'abu'], [StatusPresensi::Alpa, 'saga'],
        ] as [$s, $warna]) {
            $status[] = ['label' => $s === StatusPresensi::IzinTidakIkut ? 'Izin tidak ikut' : $s->label(), 'nilai' => $total[$s->value], 'warna' => $warna];
        }

        return [
            'persen' => $total['persen'],
            'jamTercatat' => $total['total'],
            'status' => $status,
            'sesiTotal' => $jumlahSesi,
            'sesiTerisi' => $terisi,
            'sesiPersen' => $jumlahSesi > 0 ? (int) round($terisi / $jumlahSesi * 100) : 0,
            'urlDashboard' => auth()->user()?->can(Izin::DashboardSekolah->value) && app(LingkupDashboard::class)->untuk(auth()->user()) !== null ? route('dashboard') : null,
        ];
    }
}
