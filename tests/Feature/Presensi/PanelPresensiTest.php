<?php

use App\Enums\Peran;
use App\Filament\Resources\HariLiburs\HariLiburResource;
use App\Filament\Resources\HariLiburs\Pages\ManageHariLiburs;
use App\Filament\Resources\Pengaturans\Pages\ManagePengaturans;
use App\Filament\Resources\Pengaturans\PengaturanResource;
use App\Filament\Resources\SesiPembelajarans\Pages\ManageSesiPembelajarans;
use App\Filament\Resources\SesiPembelajarans\SesiPembelajaranResource;
use App\Models\HariLibur;
use App\Models\JadwalPelajaran;
use App\Models\Pengaturan;
use App\Models\SesiPembelajaran;
use App\Services\PengaturanSekolah;
use App\Services\Presensi\JendelaPengisian;
use Database\Seeders\PeranDanIzinSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

require_once __DIR__.'/DasarPresensi.php';

beforeEach(function () {
    $this->seed(PeranDanIzinSeeder::class);
    $this->d = siapkanPresensi();
    $this->tu = akun(Peran::AdminTu);
    $this->actingAs($this->tu);
    Filament::setCurrentPanel('admin');
});

afterEach(fn () => Carbon::setTestNow());

it('membuka halaman sesi, hari libur, dan pengaturan', function () {
    foreach ([SesiPembelajaranResource::class, HariLiburResource::class, PengaturanResource::class] as $resource) {
        $this->get($resource::getUrl())->assertOk();
    }
});

it('menutup halaman presensi bagi guru, wali kelas, dan kepala sekolah', function () {
    foreach ([$this->d['userBudi'], $this->d['userSiti'], akun(Peran::KepalaSekolah)] as $user) {
        $this->actingAs($user)->get(SesiPembelajaranResource::getUrl())->assertForbidden();
    }
});

it('menampilkan sesi dengan filter status dan guru', function () {
    $lain = SesiPembelajaran::query()->create([
        'jadwal_pelajaran_id' => JadwalPelajaran::query()->create([
            'kelas_id' => $this->d['k2']->id, 'mata_pelajaran_id' => $this->d['bio']->id, 'guru_id' => $this->d['dewi']->id,
            'hari' => 1, 'jam_pelajaran_id' => $this->d['jam'][2]->id,
        ])->id,
        'kelas_id' => $this->d['k2']->id, 'tanggal' => SENIN_UJI, 'guru_id_aktual' => $this->d['dewi']->id, 'status' => 'terisi',
    ]);

    Livewire::test(ManageSesiPembelajarans::class)
        ->assertCanSeeTableRecords([$this->d['sesi'], $lain])
        ->filterTable('status', 'terisi')
        ->assertCanSeeTableRecords([$lain])->assertCanNotSeeTableRecords([$this->d['sesi']])
        ->removeTableFilter('status')
        ->filterTable('guru_id_aktual', $this->d['budi']->id)
        ->assertCanSeeTableRecords([$this->d['sesi']])->assertCanNotSeeTableRecords([$lain]);
});

it('admin TU menugaskan guru pengganti lewat aksi tabel', function () {
    Livewire::test(ManageSesiPembelajarans::class)
        ->callTableAction('tugaskan_pengganti', $this->d['sesi'], ['guru_id' => $this->d['dewi']->id]);

    expect($this->d['sesi']->refresh()->guru_id_aktual)->toBe($this->d['dewi']->id);
});

it('aksi guru pengganti menampilkan pesan bila bentrok dan tidak mengubah data', function () {
    $jadwal2 = JadwalPelajaran::query()->create([
        'kelas_id' => $this->d['k2']->id, 'mata_pelajaran_id' => $this->d['bio']->id, 'guru_id' => $this->d['dewi']->id,
        'hari' => 1, 'jam_pelajaran_id' => $this->d['jam'][1]->id,
    ]);
    SesiPembelajaran::query()->create(['jadwal_pelajaran_id' => $jadwal2->id, 'kelas_id' => $this->d['k2']->id, 'tanggal' => SENIN_UJI, 'guru_id_aktual' => $this->d['dewi']->id, 'status' => 'belum']);

    Livewire::test(ManageSesiPembelajarans::class)
        ->callTableAction('tugaskan_pengganti', $this->d['sesi'], ['guru_id' => $this->d['dewi']->id])
        ->assertNotified('Tidak dapat menugaskan');

    expect($this->d['sesi']->refresh()->guru_id_aktual)->toBe($this->d['budi']->id);
});

it('aksi bentuk sesi dari jadwal membentuk sesi untuk tanggal pilihan', function () {
    SesiPembelajaran::query()->delete();

    Livewire::test(ManageSesiPembelajarans::class)
        ->callAction('bentuk_sesi', ['tanggal' => SENIN_UJI])
        ->assertNotified('1 sesi baru dibentuk.');

    expect(SesiPembelajaran::query()->count())->toBe(1);
});

it('menandai hari libur lewat panel menghapus sesi kosong', function () {
    Livewire::test(ManageHariLiburs::class)
        ->callAction('create', ['tanggal' => SENIN_UJI, 'keterangan' => 'Libur contoh'])
        ->assertHasNoFormErrors();

    expect(HariLibur::query()->count())->toBe(1)
        ->and(SesiPembelajaran::query()->count())->toBe(0);
});

it('membatalkan hari libur lewat panel', function () {
    $libur = HariLibur::query()->create(['tanggal' => '2026-12-14']);

    Livewire::test(ManageHariLiburs::class)->callTableAction('batalkan', $libur);

    expect(HariLibur::query()->count())->toBe(0)
        ->and(SesiPembelajaran::query()->whereDate('tanggal', '2026-12-14')->count())->toBe(1);
});

it('mengubah batas pengisian presensi lewat pengaturan berlaku pada jendela guru', function () {
    $t = Livewire::test(ManagePengaturans::class);
    $baris = Pengaturan::query()->where('kunci', 'presensi.batas_isi_hari')->firstOrFail();

    $t->callTableAction('edit', $baris, ['nilai' => 3])->assertHasNoFormErrors();

    waktuUji('2026-12-10', '08:00:00'); // H+3
    expect(app(PengaturanSekolah::class)->angka('presensi.batas_isi_hari'))->toBe(3)
        ->and(app(JendelaPengisian::class)->bisaDiisiGuru($this->d['sesi']))->toBeTrue();
});

it('pengaturan menolak nilai negatif atau terlalu besar', function () {
    $baris = Pengaturan::query()->firstOrCreate(['kunci' => 'presensi.batas_isi_hari']);

    Livewire::test(ManagePengaturans::class)->callTableAction('edit', $baris, ['nilai' => -1])->assertHasFormErrors(['nilai']);
    Livewire::test(ManagePengaturans::class)->callTableAction('edit', $baris, ['nilai' => 99])->assertHasFormErrors(['nilai']);
});
