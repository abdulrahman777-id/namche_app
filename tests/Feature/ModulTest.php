<?php

use App\Enums\Peran;
use App\Filament\Pages\ModulHalaman;
use App\Filament\Resources\Akuns\Pages\ManageAkuns;
use App\Filament\Resources\PengajuanIzins\PengajuanIzinResource;
use App\Filament\Resources\SesiPembelajarans\SesiPembelajaranResource;
use App\Filament\Widgets\KehadiranHariIni;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\Modul\AksesModul;
use App\Services\Modul\DefinisiModul;
use App\Support\MenuAplikasi;
use Database\Seeders\PeranDanIzinSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

require_once __DIR__.'/Izin/DasarIzin.php';

beforeEach(function () {
    $this->seed(PeranDanIzinSeeder::class);
    Filament::setCurrentPanel('admin');
});

function matikanModul(string $kunci): void
{
    DB::table('modul')->updateOrInsert(['kunci' => $kunci], ['aktif' => false, 'created_at' => now(), 'updated_at' => now()]);
    app()->forgetInstance(AksesModul::class);
}

function menuKunci(User $user): array
{
    return array_column(app(MenuAplikasi::class)->untuk(User::query()->findOrFail($user->id), false), 'kunci');
}

it('modul bawaan menyala untuk semua peran tanpa penugasan (pilihan A)', function () {
    $d = siapkanIzin();

    foreach (['userBudi', 'userSiti', 'userAni', 'userOrtuAni', 'userWakaKes'] as $k) {
        expect(app(AksesModul::class)->punya($d[$k], 'presensi_jurnal'))->toBeTrue($k);
    }
    expect(app(AksesModul::class)->punya(akun(Peran::KepalaSekolah), 'bk'))->toBeTrue();
});

it('mematikan modul presensi dan jurnal menyembunyikan menu dan menolak alamatnya', function () {
    $d = siapkanIzin();
    expect(menuKunci($d['userBudi']))->toContain('sesi', 'persetujuan');

    matikanModul('presensi_jurnal');

    expect(menuKunci($d['userBudi']))->toBe(['pengumuman'])
        ->and(menuKunci($d['userAni']))->toBe(['pengumuman']);
    $this->actingAs($d['userBudi'])->get('/guru/sesi')->assertForbidden();
    $this->actingAs($d['userBudi'])->get('/persetujuan')->assertForbidden();
    $this->actingAs($d['userAni'])->get('/presensi')->assertForbidden();
    $this->actingAs($d['userBudi'])->get('/beranda')->assertOk();
    $this->actingAs($d['userBudi'])->get('/pengumuman')->assertOk();
});

it('mematikan modul BK tidak mengganggu modul presensi', function () {
    $ks = akun(Peran::KepalaSekolah);
    expect(menuKunci($ks))->toContain('bk', 'supervisi');

    matikanModul('bk');

    expect(menuKunci($ks))->not->toContain('bk')->toContain('supervisi');
    $this->actingAs($ks)->get('/bk')->assertForbidden();
    $this->actingAs($ks)->get('/supervisi')->assertOk();
});

it('menu panel admin dan widget milik modul ikut hilang saat modul dimatikan', function () {
    $sa = akun(Peran::SuperAdmin);
    $this->actingAs($sa);
    expect(SesiPembelajaranResource::canAccess())->toBeTrue()
        ->and(PengajuanIzinResource::canAccess())->toBeTrue()
        ->and(KehadiranHariIni::canView())->toBeTrue();

    matikanModul('presensi_jurnal');

    expect(SesiPembelajaranResource::canAccess())->toBeFalse()
        ->and(PengajuanIzinResource::canAccess())->toBeFalse()
        ->and(KehadiranHariIni::canView())->toBeFalse();
});

it('Super Admin menyalakan dan mematikan modul dari halaman Modul, tercatat di audit log', function () {
    $sa = akun(Peran::SuperAdmin);
    $this->actingAs($sa)->get(ModulHalaman::getUrl())->assertOk()->assertSee('Presensi dan jurnal')->assertSee('Bimbingan konseling');

    Livewire::test(ModulHalaman::class)->call('ubah', 'bk');
    expect(DB::table('modul')->where('kunci', 'bk')->value('aktif'))->toBeFalsy()
        ->and(AuditLog::query()->where('aksi', 'modul.mati')->count())->toBe(1);

    Livewire::test(ModulHalaman::class)->call('ubah', 'bk');
    expect(DB::table('modul')->where('kunci', 'bk')->value('aktif'))->toBeTruthy()
        ->and(AuditLog::query()->where('aksi', 'modul.nyala')->count())->toBe(1);
});

it('halaman Modul hanya untuk Super Admin', function () {
    $this->actingAs(akun(Peran::AdminTu))->get(ModulHalaman::getUrl())->assertForbidden();
    $this->actingAs(akun(Peran::Guru))->get(ModulHalaman::getUrl())->assertForbidden();
});

it('kunci modul yang tidak dikenal ditolak', function () {
    $this->actingAs(akun(Peran::SuperAdmin));

    Livewire::test(ModulHalaman::class)->call('ubah', 'tidak_ada')->assertNotFound();
});

/** Registri uji: satu modul yang ditugaskan per akun (dengan role), satu yang otomatis untuk Guru BK. */
function registriUji(): AksesModul
{
    $akses = new AksesModul([
        new DefinisiModul('uks', 'UKS', 'Modul uji', ['guru_bk'], bisaDitugaskan: true, peran: 'guru_bk'),
        new DefinisiModul('ruang', 'Peminjaman ruang', 'Modul uji', [], bisaDitugaskan: true),
        new DefinisiModul('tetap', 'Modul tetap', 'Modul uji', ['*']),
    ]);
    app()->instance(AksesModul::class, $akses);

    return $akses;
}

it('modul yang ditugaskan hanya dipakai akun yang ditugaskan', function () {
    $akses = registriUji();
    $a = akun(Peran::Guru);
    $b = akun(Peran::Guru);

    expect($akses->punya($a, 'ruang'))->toBeFalse();

    $akses->atur($a, ['ruang']);

    expect($akses->punya($a, 'ruang'))->toBeTrue()
        ->and($akses->punya($b, 'ruang'))->toBeFalse()
        ->and($akses->jumlahDitugaskan('ruang'))->toBe(1)
        ->and(AuditLog::query()->where('aksi', 'modul.atur')->count())->toBe(1);

    $akses->atur($a, []);
    expect($akses->punya($a, 'ruang'))->toBeFalse();
});

it('penugasan modul ikut memberi dan mencabut role modul (satu role per modul)', function () {
    $akses = registriUji();
    $user = akun(Peran::Guru);

    $akses->atur($user, ['uks']);
    expect($user->fresh()->hasRole('guru_bk'))->toBeTrue();

    $akses->atur($user, []);
    expect($user->fresh()->hasRole('guru_bk'))->toBeFalse()->and($user->fresh()->hasRole('guru'))->toBeTrue();
});

it('penugasan hanya menyentuh modul yang bisa ditugaskan', function () {
    $akses = registriUji();
    $user = akun(Peran::Guru);

    $akses->atur($user, ['tetap', 'tidak_ada', 'ruang']);

    expect($akses->ditugaskan($user->fresh()))->toBe(['ruang']);
});

it('role otomatis modul dan Super Admin selalu termasuk, selama modulnya menyala', function () {
    $akses = registriUji();

    expect($akses->punya(akun(Peran::GuruBk), 'uks'))->toBeTrue()
        ->and($akses->punya(akun(Peran::Guru), 'uks'))->toBeFalse()
        ->and($akses->punya(akun(Peran::SuperAdmin), 'ruang'))->toBeTrue();

    $akses->setAktif('uks', false);
    expect($akses->punya(akun(Peran::GuruBk), 'uks'))->toBeFalse()
        ->and($akses->punya(akun(Peran::SuperAdmin), 'uks'))->toBeFalse();
});

it('aksi Atur modul tersembunyi bila tidak ada modul yang bisa ditugaskan, tampil bila ada', function () {
    $sa = akun(Peran::SuperAdmin);
    $target = akun(Peran::Guru);
    $this->actingAs($sa);

    Livewire::test(ManageAkuns::class)->assertTableActionHidden('atur_modul', $target);

    registriUji();
    Livewire::test(ManageAkuns::class)->assertTableActionVisible('atur_modul', $target)
        ->callTableAction('atur_modul', $target, ['modul' => ['ruang']]);

    expect(app(AksesModul::class)->punya($target->fresh(), 'ruang'))->toBeTrue();
});
