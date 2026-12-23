<?php

use App\Enums\Izin;
use App\Enums\Peran;
use App\Models\BidangWaka;
use App\Models\Guru;
use App\Models\PenugasanBk;
use App\Models\PenugasanWaka;
use App\Models\User;
use App\Support\MenuAplikasi;
use Database\Seeders\PeranDanIzinSeeder;
use Filament\Facades\Filament;

require_once __DIR__.'/Izin/DasarIzin.php';

/**
 * Jaring pengaman role x menu. Tes ini membekukan hak akses SAAT INI, sebelum arsitektur modul dibangun:
 * perubahan yang tidak disengaja pada role, izin, atau menu akan terlihat sebagai tes gagal.
 * Bila hak akses sengaja diubah, perbarui tabel di bawah bersama perubahan itu.
 */

/** @return array<string, User> satu akun untuk setiap peran, lengkap dengan data penugasannya */
function akunPerPeran(): array
{
    $d = siapkanIzin();

    $wakaKur = Guru::query()->create(['nama' => 'Waka Kurikulum', 'nik' => '802']);
    $userWakaKur = akun(Peran::Waka, $wakaKur);
    PenugasanWaka::query()->create(['guru_id' => $wakaKur->id, 'bidang_id' => BidangWaka::query()->where('nama', 'Kurikulum')->value('id'), 'tahun_ajaran_id' => $d['ta']->id]);

    $bk = Guru::query()->create(['nama' => 'Guru BK', 'nik' => '803']);
    $userBk = akun(Peran::GuruBk, $bk);
    PenugasanBk::query()->create(['guru_id' => $bk->id, 'kelas_id' => $d['k1']->id, 'tahun_ajaran_id' => $d['ta']->id]);

    return [
        'super_admin' => akun(Peran::SuperAdmin),
        'admin_tu' => akun(Peran::AdminTu),
        'kepala_sekolah' => akun(Peran::KepalaSekolah),
        'waka_kesiswaan' => $d['userWakaKes'],
        'waka_kurikulum' => $userWakaKur,
        'wali_kelas' => $d['userSiti'],
        'guru' => $d['userBudi'],
        'guru_bk' => $userBk,
        'siswa' => $d['userAni'],
        'orang_tua' => $d['userOrtuAni'],
    ];
}

beforeEach(function () {
    $this->seed(PeranDanIzinSeeder::class);
    Filament::setCurrentPanel('admin');
});

it('menu aplikasi setiap peran sesuai matriks', function () {
    $harapan = [
        'super_admin' => ['dashboard', 'pengumuman', 'rekap', 'jurnal', 'supervisi'],
        'admin_tu' => ['dashboard', 'pengumuman', 'supervisi'],
        'kepala_sekolah' => ['dashboard', 'pengumuman', 'jurnal', 'supervisi', 'bk'],
        'waka_kesiswaan' => ['dashboard', 'persetujuan', 'izin_mengajar', 'pengumuman', 'supervisi'],
        'waka_kurikulum' => ['dashboard', 'persetujuan', 'izin_mengajar', 'pengumuman', 'jurnal', 'supervisi'],
        'wali_kelas' => ['dashboard', 'persetujuan', 'izin_mengajar', 'pengumuman', 'rekap', 'jurnal', 'rujukan'],
        'guru' => ['sesi', 'persetujuan', 'izin_mengajar', 'pengumuman'],
        'guru_bk' => ['dashboard', 'persetujuan', 'izin_mengajar', 'pengumuman', 'bk'],
        'siswa' => ['presensi', 'izin', 'pengumuman'],
        'orang_tua' => ['presensi', 'izin', 'pengumuman'],
    ];

    foreach (akunPerPeran() as $nama => $user) {
        $menu = array_column(app(MenuAplikasi::class)->untuk(User::query()->findOrFail($user->id), false), 'kunci');
        expect($menu)->toBe($harapan[$nama], "menu aplikasi untuk {$nama}");
    }
});

it('hanya Super Admin dan Admin/TU yang boleh membuka panel admin', function () {
    $panel = Filament::getPanel('admin');
    $boleh = [];
    foreach (akunPerPeran() as $nama => $user) {
        $boleh[$nama] = User::query()->findOrFail($user->id)->canAccessPanel($panel);
    }

    expect(array_keys(array_filter($boleh)))->toBe(['super_admin', 'admin_tu']);
});

it('akun di luar Super Admin dan Admin/TU ditolak di alamat panel', function () {
    foreach (akunPerPeran() as $nama => $user) {
        $respons = $this->actingAs(User::query()->findOrFail($user->id))->get('/admin/pengguna/siswas');
        in_array($nama, ['super_admin', 'admin_tu'], true) ? $respons->assertOk() : $respons->assertForbidden();
    }
});

it('izin pengelolaan hanya dimiliki Super Admin dan Admin/TU', function () {
    $pengelola = [Izin::KelolaAkun, Izin::KelolaDataInduk, Izin::KelolaJadwalPiket, Izin::AksesPanelAdmin];
    $semua = akunPerPeran();

    foreach ($pengelola as $izin) {
        $punya = collect($semua)->filter(fn (User $u) => User::query()->findOrFail($u->id)->can($izin->value))->keys()->all();
        expect($punya)->toBe(['super_admin', 'admin_tu'], $izin->value);
    }
});

it('izin sensitif dipegang peran yang tepat', function () {
    $semua = akunPerPeran();
    $pemegang = fn (Izin $izin) => collect($semua)->filter(fn (User $u) => User::query()->findOrFail($u->id)->can($izin->value))->keys()->all();

    expect($pemegang(Izin::PengaturanFonnte))->toBe(['super_admin'])
        ->and($pemegang(Izin::KelolaModul))->toBe(['super_admin'])
        ->and($pemegang(Izin::SetujuiIzinMengajar))->toBe(['kepala_sekolah'])
        ->and($pemegang(Izin::AjukanIzinMengajar))->toBe(['waka_kesiswaan', 'waka_kurikulum', 'wali_kelas', 'guru', 'guru_bk'])
        ->and($pemegang(Izin::AksesPanelPemantauan))->toBe(['super_admin', 'kepala_sekolah', 'waka_kesiswaan', 'waka_kurikulum'])
        ->and($pemegang(Izin::KoreksiPresensi))->toBe(['super_admin', 'wali_kelas'])
        ->and($pemegang(Izin::LihatAuditLog))->toBe(['super_admin', 'kepala_sekolah'])
        ->and($pemegang(Izin::LihatCatatanBk))->toBe(['kepala_sekolah'])
        ->and($pemegang(Izin::IsiPresensiJurnal))->toBe(['guru'])
        ->and($pemegang(Izin::AjukanIzinHarian))->toBe(['orang_tua'])
        ->and($pemegang(Izin::AjukanIzinPerJam))->toBe(['siswa']);
});

it('sidebar panel Super Admin memuat seluruh menu dan grup Pengaturan lengkap', function () {
    $this->actingAs(akunPerPeran()['super_admin']);
    $nav = collect(Filament::getNavigation())->mapWithKeys(
        fn ($grup) => [(string) $grup->getLabel() => collect($grup->getItems())->map(fn ($i) => $i->getLabel())->all()]
    )->all();

    expect($nav)->toBe([
        '' => ['Dasbor'],
        'Data Induk' => ['Impor Dapodik', 'Pengguna', 'Kelas', 'Mata pelajaran', 'Tahun ajaran dan semester', 'Ruang', 'Penugasan', 'Kelengkapan data'],
        'Jadwal' => ['Jam pelajaran', 'Jadwal pelajaran', 'Jadwal piket tetap', 'Piket pengganti per tanggal', 'Kalender akademik', 'Hari libur', 'Pengaturan presensi dan izin'],
        'Presensi' => ['Sesi pembelajaran', 'Perizinan'],
        'Pengaturan' => ['Data sekolah', 'Akun', 'WhatsApp', 'Modul'],
    ]);
});

it('sidebar Admin/TU sama dengan Super Admin kecuali menu WhatsApp', function () {
    $this->actingAs(akunPerPeran()['admin_tu']);
    $nav = collect(Filament::getNavigation())->mapWithKeys(
        fn ($grup) => [(string) $grup->getLabel() => collect($grup->getItems())->map(fn ($i) => $i->getLabel())->all()]
    )->all();

    expect($nav['Pengaturan'])->toBe(['Data sekolah', 'Akun'])
        ->and(array_keys($nav))->toBe(['', 'Data Induk', 'Jadwal', 'Presensi', 'Pengaturan']);
});

it('dasbor admin menampilkan tujuh widget bagi Super Admin dan Admin/TU', function () {
    $diharapkan = ['SambutanAdmin', 'KehadiranHariIni', 'PerluPerhatian', 'TrenKehadiran', 'SiswaPerTingkat', 'GuruPiketHariIni', 'PengumumanTerbaru'];

    $akun = akunPerPeran();
    foreach (['super_admin', 'admin_tu'] as $nama) {
        $this->actingAs($akun[$nama]);
        $widget = collect(Filament::getWidgets())->filter(fn (string $w) => $w::canView())->map(fn (string $w) => class_basename($w))->values()->all();
        expect($widget)->toBe($diharapkan, $nama);
    }
});
