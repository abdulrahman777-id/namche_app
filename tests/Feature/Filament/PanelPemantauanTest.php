<?php

use App\Enums\Peran;
use App\Filament\Pemantauan\Pages\RekapGuruHalaman;
use App\Filament\Pemantauan\Pages\SupervisiMengajar;
use App\Filament\Pemantauan\Widgets\JamKosongHariIni;
use App\Filament\Pemantauan\Widgets\RingkasanMengajarBulanIni;
use App\Models\BidangWaka;
use App\Models\Guru;
use App\Models\JurnalMengajar;
use App\Models\PenugasanWaka;
use App\Models\SesiPembelajaran;
use App\Models\User;
use App\Services\Modul\AksesModul;
use Database\Seeders\PeranDanIzinSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

require_once __DIR__.'/../Izin/DasarIzin.php';

function sesiPantau(array $d, string $tanggal, string $status, ?string $kemajuan, ?string $diisi = null): SesiPembelajaran
{
    $sesi = SesiPembelajaran::query()->where('jadwal_pelajaran_id', $d['jadwal']->id)->whereDate('tanggal', $tanggal)->first()
        ?? SesiPembelajaran::query()->create(['jadwal_pelajaran_id' => $d['jadwal']->id, 'tanggal' => $tanggal, 'kelas_id' => $d['k1']->id, 'guru_id_aktual' => $d['budi']->id, 'status' => 'belum']);
    $sesi->update(['status' => $status, 'diisi_pada' => $diisi]);
    if ($kemajuan !== null) {
        JurnalMengajar::query()->updateOrCreate(['sesi_id' => $sesi->id], ['materi' => 'Materi', 'kemajuan_kelas' => $kemajuan]);
    }

    return $sesi->refresh();
}

beforeEach(function () {
    $this->seed(PeranDanIzinSeeder::class);
    $this->d = siapkanIzin(); // Senin 7 Des 2026 pukul 08:00; sesi 7 Des jam 1 sudah lewat dan belum disimpan
    $this->tepat = sesiPantau($this->d, '2026-12-01', 'selesai', 'Bab 1 selesai', '2026-12-01 10:00:00');
    $this->kosong = sesiPantau($this->d, '2026-12-02', 'terisi', null, '2026-12-02 10:00:00');

    $this->ks = akun(Peran::KepalaSekolah);
    $wk = Guru::query()->create(['nama' => 'Waka Kurikulum', 'nik' => '802']);
    $this->wakaKur = akun(Peran::Waka, $wk);
    PenugasanWaka::query()->create(['guru_id' => $wk->id, 'bidang_id' => BidangWaka::query()->where('nama', 'Kurikulum')->value('id'), 'tahun_ajaran_id' => $this->d['ta']->id]);
    Filament::setCurrentPanel('pemantauan');
});

afterEach(fn () => Carbon::setTestNow());

it('hanya pimpinan yang dapat membuka panel pemantauan, dan panel admin tetap tertutup bagi mereka', function () {
    $panelPantau = Filament::getPanel('pemantauan');
    $panelAdmin = Filament::getPanel('admin');
    $akun = ['ks' => $this->ks, 'wakaKur' => $this->wakaKur, 'wakaKes' => $this->d['userWakaKes'], 'sa' => akun(Peran::SuperAdmin),
        'tu' => akun(Peran::AdminTu), 'guru' => $this->d['userBudi'], 'wali' => $this->d['userSiti'], 'siswa' => $this->d['userAni'], 'ortu' => $this->d['userOrtuAni']];

    $bisaPantau = collect($akun)->filter(fn (User $u) => User::query()->findOrFail($u->id)->canAccessPanel($panelPantau))->keys()->all();
    $bisaAdmin = collect($akun)->filter(fn (User $u) => User::query()->findOrFail($u->id)->canAccessPanel($panelAdmin))->keys()->all();

    expect($bisaPantau)->toBe(['ks', 'wakaKur', 'wakaKes', 'sa'])
        ->and($bisaAdmin)->toBe(['sa', 'tu']);
});

it('alamat panel pemantauan terbuka bagi pimpinan dan ditolak bagi guru', function () {
    $this->actingAs($this->ks)->get('/pemantauan')->assertOk();
    $this->actingAs($this->d['userWakaKes'])->get('/pemantauan')->assertOk();
    $this->actingAs($this->d['userBudi'])->get('/pemantauan')->assertForbidden();
    $this->actingAs($this->d['userAni'])->get('/pemantauan')->assertForbidden();
    $this->actingAs($this->ks)->get('/admin')->assertForbidden();
});

it('Kepala Sekolah dan Waka Kurikulum melihat supervisi dan rekap; Waka lain hanya supervisi', function () {
    foreach ([$this->ks, $this->wakaKur] as $u) {
        $this->actingAs($u);
        expect(SupervisiMengajar::canAccess())->toBeTrue()->and(RekapGuruHalaman::canAccess())->toBeTrue();
    }

    $this->actingAs($this->d['userWakaKes']);
    expect(SupervisiMengajar::canAccess())->toBeTrue()->and(RekapGuruHalaman::canAccess())->toBeFalse();
    $this->get('/pemantauan/rekap-guru')->assertForbidden();
});

it('supervisi menampilkan seluruh kategori bagi Kepala Sekolah, dengan label jam kosong', function () {
    $this->actingAs($this->ks);

    Livewire::test(SupervisiMengajar::class)
        ->assertCanSeeTableRecords([$this->tepat, $this->kosong, $this->d['sesi']])
        ->assertSee('Jam kosong')->assertSee('Terisi tepat waktu')->assertSee('Bab 1 selesai');
});

it('supervisi menyaring status dan Waka non-Kurikulum hanya melihat jam kosong tanpa jurnal', function () {
    $this->actingAs($this->ks);
    Livewire::test(SupervisiMengajar::class)
        ->filterTable('rentang', ['dari' => '2026-12-01', 'sampai' => '2026-12-07'])->filterTable('kategori', 'tepat_waktu')
        ->assertCanSeeTableRecords([$this->tepat])->assertCanNotSeeTableRecords([$this->kosong, $this->d['sesi']]);

    $this->actingAs($this->d['userWakaKes']);
    Livewire::test(SupervisiMengajar::class)
        ->filterTable('rentang', ['dari' => '2026-12-01', 'sampai' => '2026-12-07'])
        ->set('tableFilters.kategori.value', 'tepat_waktu') // dipaksa dari klien
        ->assertCanSeeTableRecords([$this->kosong, $this->d['sesi']])->assertCanNotSeeTableRecords([$this->tepat])
        ->assertDontSee('Bab 1 selesai');
});

it('Waka Kurikulum dapat menugaskan guru pengganti pada jam kosong, Kepala Sekolah tidak', function () {
    $this->actingAs($this->wakaKur);
    Livewire::test(SupervisiMengajar::class)->assertTableActionVisible('pengganti', $this->kosong)
        ->assertTableActionHidden('pengganti', $this->tepat)
        ->callTableAction('pengganti', $this->kosong, ['guru_id' => $this->d['dewi']->id]);
    expect($this->kosong->refresh()->guru_id_aktual)->toBe($this->d['dewi']->id);

    $this->actingAs($this->ks);
    Livewire::test(SupervisiMengajar::class)->assertTableActionHidden('pengganti', $this->d['sesi']);
});

it('rekap per guru tampil dan dapat diunduh bagi Kepala Sekolah', function () {
    $this->actingAs($this->ks);

    Livewire::test(RekapGuruHalaman::class)
        ->assertSee($this->d['budi']->nama)->assertSee('Jam kosong')
        ->call('unduh')->assertFileDownloaded('rekap-mengajar-2026-12.xlsx');

    // Bulan dari klien yang tidak ada di daftar jatuh ke bulan berjalan.
    Livewire::test(RekapGuruHalaman::class)->set('bulan', '1999-01')->assertSee($this->d['budi']->nama);
});

it('widget pemantauan mengikuti cakupan dan modul', function () {
    $this->actingAs($this->ks);
    expect(JamKosongHariIni::canView())->toBeTrue()->and(RingkasanMengajarBulanIni::canView())->toBeTrue();

    $this->actingAs($this->d['userWakaKes']);
    expect(JamKosongHariIni::canView())->toBeTrue()->and(RingkasanMengajarBulanIni::canView())->toBeFalse();

    Livewire::test(JamKosongHariIni::class)->assertSee('Jam kosong hari ini')->assertSee($this->d['budi']->nama);

    DB::table('modul')->insert(['kunci' => 'presensi_jurnal', 'aktif' => false, 'created_at' => now(), 'updated_at' => now()]);
    app()->forgetInstance(AksesModul::class);
    expect(JamKosongHariIni::canView())->toBeFalse()->and(SupervisiMengajar::canAccess())->toBeFalse();
});

it('dasbor pemantauan menampilkan ringkasan bulan ini bagi Kepala Sekolah', function () {
    $this->actingAs($this->ks)->get('/pemantauan')->assertOk()
        ->assertSee('Selamat datang')->assertSee('Jam kosong hari ini')->assertSee('Rekap per guru');
});
