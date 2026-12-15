<?php

use App\Actions\Presensi\SimpanSesiGuru;
use App\Enums\Izin;
use App\Enums\Peran;
use App\Models\BidangWaka;
use App\Models\JadwalPelajaran;
use App\Models\PengajuanIzin;
use App\Models\SesiPembelajaran;
use App\Models\User;
use Database\Seeders\PeranDanIzinSeeder;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

require_once __DIR__.'/Presensi/DasarPresensi.php';
require_once __DIR__.'/Izin/DasarIzin.php';

beforeEach(function () {
    $this->seed(PeranDanIzinSeeder::class);
});

function penggunaDengan(Peran ...$peran): User
{
    $user = User::factory()->create();
    $user->assignRole(array_map(fn (Peran $p) => $p->value, $peran));

    return $user;
}

it('membuat seluruh role dan permission', function () {
    expect(Role::query()->count())->toBe(count(Peran::cases()))
        ->and(Permission::query()->count())->toBe(count(Izin::cases()));
});

it('idempotent: seeder dapat dijalankan ulang tanpa menggandakan data', function () {
    $this->seed(PeranDanIzinSeeder::class);

    expect(Role::query()->count())->toBe(count(Peran::cases()))
        ->and(Permission::query()->count())->toBe(count(Izin::cases()));
});

it('membuat bidang waka Kurikulum, Kesiswaan, Sarpras, dan Humas', function () {
    expect(BidangWaka::query()->pluck('nama')->all())
        ->toEqualCanonicalizing(['Kurikulum', 'Kesiswaan', 'Sarpras', 'Humas']);
});

it('orang tua hanya mengajukan izin harian, siswa hanya izin per jam', function () {
    $ortu = penggunaDengan(Peran::OrangTua);
    $siswa = penggunaDengan(Peran::Siswa);

    expect($ortu->can(Izin::AjukanIzinHarian->value))->toBeTrue()
        ->and($ortu->can(Izin::AjukanIzinPerJam->value))->toBeFalse()
        ->and($siswa->can(Izin::AjukanIzinPerJam->value))->toBeTrue()
        ->and($siswa->can(Izin::AjukanIzinHarian->value))->toBeFalse();
});

it('hanya guru yang mengisi presensi dan jurnal', function () {
    expect(penggunaDengan(Peran::Guru)->can(Izin::IsiPresensiJurnal->value))->toBeTrue();

    foreach ([Peran::GuruPiket, Peran::WaliKelas, Peran::KepalaSekolah, Peran::AdminTu, Peran::Siswa, Peran::OrangTua] as $peran) {
        expect(penggunaDengan($peran)->can(Izin::IsiPresensiJurnal->value))->toBeFalse($peran->value);
    }
});

it('koreksi presensi hanya untuk super admin dan wali kelas', function () {
    expect(penggunaDengan(Peran::SuperAdmin)->can(Izin::KoreksiPresensi->value))->toBeTrue()
        ->and(penggunaDengan(Peran::WaliKelas)->can(Izin::KoreksiPresensi->value))->toBeTrue()
        ->and(penggunaDengan(Peran::KepalaSekolah)->can(Izin::KoreksiPresensi->value))->toBeFalse()
        ->and(penggunaDengan(Peran::AdminTu)->can(Izin::KoreksiPresensi->value))->toBeFalse()
        ->and(penggunaDengan(Peran::Guru)->can(Izin::KoreksiPresensi->value))->toBeFalse();
});

it('izin per jam disetujui guru dan guru piket', function () {
    expect(penggunaDengan(Peran::Guru)->can(Izin::SetujuiIzinPerJam->value))->toBeTrue()
        ->and(penggunaDengan(Peran::GuruPiket)->can(Izin::SetujuiIzinPerJam->value))->toBeTrue()
        ->and(penggunaDengan(Peran::WaliKelas)->can(Izin::SetujuiIzinPerJam->value))->toBeFalse()
        ->and(penggunaDengan(Peran::Siswa)->can(Izin::SetujuiIzinPerJam->value))->toBeFalse();
});

it('izin harian disetujui wali kelas dan dispensasi disetujui waka', function () {
    expect(penggunaDengan(Peran::WaliKelas)->can(Izin::SetujuiIzinHarian->value))->toBeTrue()
        ->and(penggunaDengan(Peran::Waka)->can(Izin::SetujuiIzinHarian->value))->toBeFalse()
        ->and(penggunaDengan(Peran::Waka)->can(Izin::SetujuiDispensasi->value))->toBeTrue()
        ->and(penggunaDengan(Peran::WaliKelas)->can(Izin::SetujuiDispensasi->value))->toBeFalse();
});

it('kepala sekolah hanya melihat: tidak mengelola data maupun mengoreksi', function () {
    $ks = penggunaDengan(Peran::KepalaSekolah);

    expect($ks->can(Izin::DashboardSekolah->value))->toBeTrue()
        ->and($ks->can(Izin::LihatJurnalSemua->value))->toBeTrue()
        ->and($ks->can(Izin::LihatCatatanBk->value))->toBeTrue()
        ->and($ks->can(Izin::LihatAuditLog->value))->toBeTrue()
        ->and($ks->can(Izin::KelolaDataInduk->value))->toBeFalse()
        ->and($ks->can(Izin::KelolaAkun->value))->toBeFalse()
        ->and($ks->can(Izin::KoreksiPresensi->value))->toBeFalse();
});

it('catatan BK dikelola guru BK dan hanya dilihat kepala sekolah', function () {
    expect(penggunaDengan(Peran::GuruBk)->can(Izin::KelolaCatatanBk->value))->toBeTrue()
        ->and(penggunaDengan(Peran::KepalaSekolah)->can(Izin::LihatCatatanBk->value))->toBeTrue()
        ->and(penggunaDengan(Peran::SuperAdmin)->can(Izin::LihatCatatanBk->value))->toBeFalse()
        ->and(penggunaDengan(Peran::Guru)->can(Izin::LihatCatatanBk->value))->toBeFalse()
        ->and(penggunaDengan(Peran::Guru)->can(Izin::KelolaCatatanBk->value))->toBeFalse();
});

it('pengaturan Fonnte hanya untuk super admin', function () {
    expect(penggunaDengan(Peran::SuperAdmin)->can(Izin::PengaturanFonnte->value))->toBeTrue();

    foreach (array_filter(Peran::cases(), fn (Peran $p) => $p !== Peran::SuperAdmin) as $peran) {
        expect(penggunaDengan($peran)->can(Izin::PengaturanFonnte->value))->toBeFalse($peran->value);
    }
});

it('kelola akun, data induk, dan jadwal hanya untuk super admin dan TU', function () {
    foreach ([Izin::KelolaAkun, Izin::KelolaDataInduk, Izin::KelolaJadwalPiket] as $izin) {
        expect(penggunaDengan(Peran::SuperAdmin)->can($izin->value))->toBeTrue($izin->value)
            ->and(penggunaDengan(Peran::AdminTu)->can($izin->value))->toBeTrue($izin->value)
            ->and(penggunaDengan(Peran::Waka)->can($izin->value))->toBeFalse($izin->value)
            ->and(penggunaDengan(Peran::Guru)->can($izin->value))->toBeFalse($izin->value);
    }
});

it('audit log hanya untuk super admin dan kepala sekolah', function () {
    expect(penggunaDengan(Peran::SuperAdmin)->can(Izin::LihatAuditLog->value))->toBeTrue()
        ->and(penggunaDengan(Peran::KepalaSekolah)->can(Izin::LihatAuditLog->value))->toBeTrue()
        ->and(penggunaDengan(Peran::AdminTu)->can(Izin::LihatAuditLog->value))->toBeFalse()
        ->and(penggunaDengan(Peran::Waka)->can(Izin::LihatAuditLog->value))->toBeFalse();
});

it('satu pengguna dapat memegang beberapa role dan hak digabung', function () {
    $user = penggunaDengan(Peran::Guru, Peran::WaliKelas, Peran::GuruPiket);

    expect($user->can(Izin::IsiPresensiJurnal->value))->toBeTrue()
        ->and($user->can(Izin::KoreksiPresensi->value))->toBeTrue()
        ->and($user->can(Izin::SetujuiIzinHarian->value))->toBeTrue()
        ->and($user->can(Izin::SetujuiIzinPerJam->value))->toBeTrue();
});

it('panel admin hanya dapat dibuka super admin dan TU', function () {
    $panel = Filament::getPanel('admin');

    expect(penggunaDengan(Peran::SuperAdmin)->canAccessPanel($panel))->toBeTrue()
        ->and(penggunaDengan(Peran::AdminTu)->canAccessPanel($panel))->toBeTrue()
        ->and(penggunaDengan(Peran::KepalaSekolah)->canAccessPanel($panel))->toBeFalse()
        ->and(penggunaDengan(Peran::Guru)->canAccessPanel($panel))->toBeFalse()
        ->and(penggunaDengan(Peran::OrangTua)->canAccessPanel($panel))->toBeFalse();
});

it('pergantian tahun ajaran tidak membutuhkan perubahan role', function () {
    // Role bersifat jabatan; hak per tahun ajaran dikelola lewat tabel penugasan.
    expect(Schema::hasColumn('roles', 'tahun_ajaran_id'))->toBeFalse()
        ->and(Schema::hasColumn('wali_kelas', 'tahun_ajaran_id'))->toBeTrue()
        ->and(Schema::hasColumn('penugasan_bk', 'tahun_ajaran_id'))->toBeTrue()
        ->and(Schema::hasColumn('penugasan_waka', 'tahun_ajaran_id'))->toBeTrue();
});

// Tes otorisasi berbasis data (Policy).
it('orang tua tidak dapat membuka data anak orang lain', function () {
    $d = siapkanIzin();
    $lain = $d['userOrtuBudi'];
    $izin = PengajuanIzin::create([
        'siswa_id' => $d['siswa']['Ani']->id, 'jenis' => 'sakit', 'tanggal_mulai' => today(), 'tanggal_selesai' => today(),
        'alasan' => 'Demam', 'status' => 'diajukan', 'diajukan_oleh' => $d['userOrtuAni']->id,
    ]);

    expect($d['userOrtuAni']->can('lihat', $izin))->toBeTrue()
        ->and($lain->can('lihat', $izin))->toBeFalse();
});

it('guru tidak dapat mengisi sesi guru lain', function () {
    $d = siapkanPresensi();

    expect($d['userBudi']->can('isi', $d['sesi']))->toBeTrue()
        ->and($d['userDewi']->can('isi', $d['sesi']))->toBeFalse()
        ->and($d['userSiti']->can('isi', $d['sesi']))->toBeFalse();

    expect(fn () => app(SimpanSesiGuru::class)->jalankan($d['sesi'], $d['userDewi'], [], []))
        ->toThrow(AuthorizationException::class);

    Carbon::setTestNow();
});

it('wali kelas hanya dapat mengoreksi presensi kelasnya', function () {
    $d = siapkanPresensi();
    $jadwalLain = JadwalPelajaran::query()->create([
        'kelas_id' => $d['k2']->id, 'mata_pelajaran_id' => $d['bio']->id, 'guru_id' => $d['dewi']->id,
        'hari' => 1, 'jam_pelajaran_id' => $d['jam'][2]->id,
    ]);
    $sesiLain = SesiPembelajaran::query()->create([
        'jadwal_pelajaran_id' => $jadwalLain->id, 'kelas_id' => $d['k2']->id, 'tanggal' => SENIN_UJI,
        'guru_id_aktual' => $d['dewi']->id, 'status' => 'belum',
    ]);

    expect($d['userSiti']->can('koreksi', $d['sesi']))->toBeTrue()
        ->and($d['userSiti']->can('koreksi', $sesiLain))->toBeFalse()
        ->and($d['userBudi']->can('koreksi', $d['sesi']))->toBeFalse();

    Carbon::setTestNow();
});
