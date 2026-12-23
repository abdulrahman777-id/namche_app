<?php

namespace App\Support;

use App\Enums\Izin;
use App\Enums\Peran;
use App\Enums\StatusIzin;
use App\Models\IzinMengajar;
use App\Models\User;
use App\Services\Bk\KasusBk;
use App\Services\Bk\LingkupBk;
use App\Services\Bk\LingkupRujukan;
use App\Services\Dashboard\LingkupDashboard;
use App\Services\Izin\AntreanPersetujuan;
use App\Services\Modul\AksesModul;
use App\Services\Modul\RegistriModul;
use App\Services\Pengumuman\AudiensPengumuman;
use App\Services\PenugasanService;

/**
 * Daftar menu aplikasi (siswa, orang tua, guru, pimpinan) sesuai hak pengguna.
 * Dipakai beranda (ubin menu) dan navigasi bawah, agar keduanya selalu sejalan.
 */
class MenuAplikasi
{
    public function __construct(
        private PenugasanService $penugasan,
        private LingkupDashboard $lingkup,
        private LingkupBk $lingkupBk,
        private KasusBk $kasusBk,
        private LingkupRujukan $rujukan,
        private AntreanPersetujuan $antrean,
        private AudiensPengumuman $audiens,
        private AksesModul $modul,
    ) {}

    /**
     * @return list<array{kunci: string, judul: string, label: string, ket: string, url: string, rute: string, ikon: string, warna: string, angka: int}>
     */
    public function untuk(User $user, bool $denganAngka = true): array
    {
        $menu = [];
        foreach ($this->daftar($user, $denganAngka) as $item) {
            $menu[] = $item;
        }

        return $menu;
    }

    /**
     * Menu ditelusuri satu per satu; syarat tiap menu baru diperiksa saat menu itu diminta,
     * sehingga navigasi bawah (cukup dua menu utama) tidak menjalankan semua kueri hak akses.
     *
     * @return \Generator<int, array{kunci: string, judul: string, label: string, ket: string, url: string, rute: string, ikon: string, warna: string, angka: int}>
     */
    private function daftar(User $user, bool $denganAngka): \Generator
    {
        $memo = [];
        $sekali = function (string $kunci, \Closure $hitung) use (&$memo) {
            if (! array_key_exists($kunci, $memo)) {
                $memo[$kunci] = $hitung();
            }

            return $memo[$kunci];
        };

        $guruId = fn () => $sekali('guruId', fn () => $this->penugasan->guruId($user));
        $punyaKelasWali = fn () => $sekali('wali', fn () => $this->penugasan->kelasWaliIds($user)->isNotEmpty());
        $orangTua = $user->can(Izin::AjukanIzinHarian->value);
        $punyaAnak = fn () => $orangTua && $sekali('anak', fn () => $user->anak()->isNotEmpty());
        $wakaKurikulum = fn () => $sekali('wakaKur', fn () => $user->can(Izin::LihatJurnalSemua->value) && $this->penugasan->adalahWakaBidang($user, 'Kurikulum'));
        $pimpinan = fn () => $user->hasAnyRole([Peran::SuperAdmin->value, Peran::KepalaSekolah->value]);
        $persetujuan = fn () => $guruId() !== null || $user->hasAnyRole([Peran::WaliKelas->value, Peran::Waka->value]);

        $jumlahPersetujuan = fn () => $denganAngka ? $this->antrean->jumlah($user) : 0;
        $izinMengajarMenunggu = fn () => $denganAngka && $guruId() !== null ? IzinMengajar::query()->where('guru_id', $guruId())->where('status', StatusIzin::Diajukan->value)->count() : 0;
        $bkPengingat = fn () => $sekali('bkPengingat', fn () => $denganAngka
            ? ['tindak' => $this->kasusBk->jumlahJatuhTempo($user), 'rujukan' => $this->rujukan->jumlahBaru($user)]
            : ['tindak' => 0, 'rujukan' => 0]);
        $bkAngka = fn () => array_sum($bkPengingat());
        $bkKet = function () use ($bkPengingat) {
            $p = $bkPengingat();
            $bagian = array_filter([$p['tindak'] > 0 ? $p['tindak'].' tindak lanjut jatuh tempo' : null, $p['rujukan'] > 0 ? $p['rujukan'].' rujukan baru' : null]);

            return $bagian === [] ? 'Catatan siswa bimbingan' : implode(' · ', $bagian);
        };
        $pengumumanBaru = fn () => $denganAngka ? $this->audiens->untuk($user)->where('created_at', '>=', now()->subDays(3))->count() : 0;

        $daftar = [
            [fn () => $guruId() !== null && $user->can(Izin::IsiPresensiJurnal->value), 'sesi', 'Sesi mengajar hari ini', 'Sesi', fn () => 'Isi presensi siswa dan jurnal kelas', 'guru.sesi', 'academic-cap', 'daun', fn () => 0],
            [fn () => $user->can(Izin::LihatPresensiTerbatas->value) && ($user->siswa !== null || $punyaAnak()), 'presensi', 'Lihat presensi', 'Presensi', fn () => 'Kehadiran per jam pelajaran setiap bulan', 'presensi.saya', 'calendar-days', 'daun', fn () => 0],
            [fn () => $this->lingkup->untuk($user) !== null, 'dashboard', 'Dashboard kehadiran', 'Dashboard', fn () => 'Kehadiran per kelas, tren, dan alpa berulang', 'dashboard', 'chart-bar-square', 'toska', fn () => 0],
            [fn () => $punyaAnak() || ($user->can(Izin::AjukanIzinPerJam->value) && $user->siswa !== null), 'izin', $orangTua ? 'Izin anak' : 'Izin tidak mengikuti pelajaran', 'Izin', fn () => $orangTua ? 'Ajukan izin sakit atau keperluan keluarga' : 'Ajukan izin untuk jam pelajaran tertentu', 'izin', 'document-text', 'kunyit', fn () => 0],
            [$persetujuan, 'persetujuan', 'Persetujuan izin', 'Persetujuan', fn ($n) => $n > 0 ? $n.' menunggu keputusan Anda' : 'Tidak ada pengajuan yang menunggu', 'persetujuan', 'check-badge', 'kunyit', $jumlahPersetujuan],
            [fn () => $guruId() !== null && $user->can(Izin::AjukanIzinMengajar->value), 'izin_mengajar', 'Izin mengajar', 'Izin mengajar', fn ($n) => $n > 0 ? $n.' pengajuan menunggu keputusan' : 'Ajukan izin tidak mengajar', 'izin.mengajar', 'document-minus', 'kunyit', $izinMengajarMenunggu],
            [fn () => true, 'pengumuman', 'Pengumuman', 'Pengumuman', fn ($n) => $n > 0 ? $n.' baru dalam tiga hari terakhir' : 'Kabar dan edaran dari sekolah', 'pengumuman', 'megaphone', 'saga', $pengumumanBaru],
            [fn () => $user->can(Izin::KoreksiPresensi->value) && ($user->hasRole(Peran::SuperAdmin->value) || $punyaKelasWali()), 'rekap', 'Rekap kelas dan koreksi presensi', 'Rekap', fn () => 'Ringkasan kelas perwalian Anda', 'wali.rekap', 'table-cells', 'daun', fn () => 0],
            [fn () => $pimpinan() || $wakaKurikulum() || ($user->can(Izin::LihatJurnalKelas->value) && $punyaKelasWali()), 'jurnal', 'Jurnal mengajar', 'Jurnal', fn () => 'Catatan materi dari setiap sesi', 'jurnal', 'book-open', 'toska', fn () => 0],
            [fn () => $pimpinan() || $user->can(Izin::LihatPresensiSemua->value) || $wakaKurikulum(), 'supervisi', 'Supervisi mengajar', 'Supervisi', fn () => 'Kehadiran guru dan guru pengganti', 'supervisi', 'clipboard-document-list', 'toska', fn () => 0],
            [fn () => $this->lingkupBk->berhak($user), 'bk', 'Bimbingan konseling', 'BK', $bkKet, 'bk', 'chat-bubble-left-right', 'saga', $bkAngka],
            [fn () => $this->rujukan->kelasPengirim($user)->isNotEmpty(), 'rujukan', 'Rujuk siswa ke BK', 'Rujukan', fn () => 'Ajukan siswa yang perlu bimbingan konseling', 'rujukan', 'hand-raised', 'saga', fn () => 0],
        ];

        // Menu milik modul hanya muncul bila modulnya menyala dan pengguna termasuk di dalamnya (diperiksa lebih dulu: murah).
        $modulMenu = ['bk' => RegistriModul::BK, 'rujukan' => RegistriModul::BK, 'pengumuman' => null];

        foreach ($daftar as [$tampil, $kunci, $judul, $label, $ket, $rute, $ikon, $warna, $angka]) {
            $kunciModul = array_key_exists($kunci, $modulMenu) ? $modulMenu[$kunci] : RegistriModul::PRESENSI_JURNAL;
            if ($kunciModul !== null && ! $this->modul->punya($user, $kunciModul)) {
                continue;
            }

            if ($tampil()) {
                $n = (int) $angka();
                yield ['kunci' => $kunci, 'judul' => $judul, 'label' => $label, 'ket' => $ket($n), 'url' => route($rute), 'rute' => $rute, 'ikon' => $ikon, 'warna' => $warna, 'angka' => $n];
            }
        }
    }

    /**
     * Navigasi bawah: Beranda, dua menu utama peran ini, lalu Pengumuman.
     *
     * @return list<array{label: string, url: string, rute: string, ikon: string}>
     */
    public function navigasiBawah(User $user): array
    {
        $ringkas = fn (array $m) => ['label' => $m['label'], 'url' => $m['url'], 'rute' => $m['rute'], 'ikon' => $m['ikon']];
        $utama = [];
        foreach ($this->daftar($user, denganAngka: false) as $m) {
            if ($m['kunci'] !== 'pengumuman') {
                $utama[] = $ringkas($m);
                if (count($utama) === 2) {
                    break;
                }
            }
        }

        return [
            ['label' => 'Beranda', 'url' => route('beranda'), 'rute' => 'beranda', 'ikon' => 'home'],
            ...$utama,
            ['label' => 'Pengumuman', 'url' => route('pengumuman'), 'rute' => 'pengumuman', 'ikon' => 'megaphone'],
        ];
    }
}
