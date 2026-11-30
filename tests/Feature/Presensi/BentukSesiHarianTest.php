<?php

use App\Actions\Sesi\BentukSesiHarian;
use App\Actions\Sesi\TandaiHariLibur;
use App\Jobs\BentukSesiHarianJob;
use App\Models\HariLibur;
use App\Models\JadwalPelajaran;
use App\Models\Kelas;
use App\Models\Presensi;
use App\Models\SesiPembelajaran;
use App\Models\TahunAjaran;
use Database\Seeders\PeranDanIzinSeeder;
use Illuminate\Support\Carbon;

require_once __DIR__.'/DasarPresensi.php';

beforeEach(function () {
    $this->seed(PeranDanIzinSeeder::class);
    $this->d = siapkanPresensi();
    SesiPembelajaran::query()->delete(); // mulai tanpa sesi; tiap tes membentuknya sendiri
});

afterEach(fn () => Carbon::setTestNow());

it('membentuk sesi dari jadwal pada hari yang sesuai', function () {
    JadwalPelajaran::query()->create([
        'kelas_id' => $this->d['k2']->id, 'mata_pelajaran_id' => $this->d['bio']->id, 'guru_id' => $this->d['siti']->id,
        'hari' => 2, 'jam_pelajaran_id' => $this->d['jam'][1]->id, // Selasa
    ]);

    expect(app(BentukSesiHarian::class)->jalankan(SENIN_UJI))->toBe(1);

    $sesi = SesiPembelajaran::query()->first();
    expect($sesi->tanggal->toDateString())->toBe(SENIN_UJI)
        ->and($sesi->kelas_id)->toBe($this->d['k1']->id)
        ->and($sesi->guru_id_aktual)->toBe($this->d['budi']->id)
        ->and($sesi->status)->toBe(SesiPembelajaran::BELUM)
        ->and(app(BentukSesiHarian::class)->jalankan('2026-12-08'))->toBe(1);
});

it('idempoten: menjalankan ulang tidak menggandakan sesi', function () {
    $aksi = app(BentukSesiHarian::class);

    expect($aksi->jalankan(SENIN_UJI))->toBe(1)
        ->and($aksi->jalankan(SENIN_UJI))->toBe(0)
        ->and(SesiPembelajaran::query()->count())->toBe(1);
});

it('tidak membentuk sesi pada hari libur', function () {
    HariLibur::query()->create(['tanggal' => SENIN_UJI, 'keterangan' => 'Libur contoh']);

    expect(app(BentukSesiHarian::class)->jalankan(SENIN_UJI))->toBe(0)
        ->and(SesiPembelajaran::query()->count())->toBe(0);
});

it('tidak membentuk sesi di luar tahun ajaran aktif atau tanpa tahun ajaran aktif', function () {
    expect(app(BentukSesiHarian::class)->jalankan('2027-07-05'))->toBe(0) // setelah 26 Juni 2027, Senin
        ->and(app(BentukSesiHarian::class)->jalankan('2026-06-29'))->toBe(0); // sebelum 13 Juli 2026, Senin

    TahunAjaran::query()->update(['aktif' => false]);
    expect(app(BentukSesiHarian::class)->jalankan(SENIN_UJI))->toBe(0);
});

it('hanya membentuk sesi untuk kelas pada tahun ajaran aktif', function () {
    $lama = TahunAjaran::query()->create(['nama' => '2025/2026', 'tanggal_mulai' => '2025-07-14', 'tanggal_selesai' => '2026-06-27']);
    $kelasLama = Kelas::query()->create(['tahun_ajaran_id' => $lama->id, 'tingkat' => 12, 'nama' => 'XII F-1']);
    JadwalPelajaran::query()->create([
        'kelas_id' => $kelasLama->id, 'mata_pelajaran_id' => $this->d['bio']->id, 'guru_id' => $this->d['dewi']->id,
        'hari' => 1, 'jam_pelajaran_id' => $this->d['jam'][2]->id,
    ]);

    app(BentukSesiHarian::class)->jalankan(SENIN_UJI);

    expect(SesiPembelajaran::query()->pluck('kelas_id')->all())->toBe([$this->d['k1']->id]);
});

it('perintah sesi:bentuk dan scheduler harian terdaftar', function () {
    $this->artisan('sesi:bentuk', ['tanggal' => SENIN_UJI])->assertSuccessful();
    expect(SesiPembelajaran::query()->count())->toBe(1);

    $this->artisan('schedule:list')->expectsOutputToContain('bentuk-sesi-harian')->assertSuccessful();
});

it('job harian membentuk sesi hari ini dan besok', function () {
    JadwalPelajaran::query()->create([
        'kelas_id' => $this->d['k1']->id, 'mata_pelajaran_id' => $this->d['bio']->id, 'guru_id' => $this->d['siti']->id,
        'hari' => 2, 'jam_pelajaran_id' => $this->d['jam'][2]->id,
    ]);

    (new BentukSesiHarianJob)->handle(app(BentukSesiHarian::class));

    expect(SesiPembelajaran::query()->count())->toBe(2);
});

it('menandai hari libur menghapus sesi kosong tetapi mempertahankan sesi yang sudah berisi', function () {
    JadwalPelajaran::query()->create([
        'kelas_id' => $this->d['k2']->id, 'mata_pelajaran_id' => $this->d['bio']->id, 'guru_id' => $this->d['siti']->id,
        'hari' => 1, 'jam_pelajaran_id' => $this->d['jam'][2]->id,
    ]);
    app(BentukSesiHarian::class)->jalankan(SENIN_UJI);
    $terisi = SesiPembelajaran::query()->where('kelas_id', $this->d['k1']->id)->first();
    Presensi::query()->create(['sesi_id' => $terisi->id, 'siswa_id' => $this->d['siswa']['Ani']->id, 'status' => 'hadir']);

    $dihapus = app(TandaiHariLibur::class)->jalankan(SENIN_UJI, 'Libur nasional contoh');

    expect($dihapus)->toBe(1)
        ->and(SesiPembelajaran::query()->count())->toBe(1)
        ->and(SesiPembelajaran::query()->first()->id)->toBe($terisi->id)
        ->and(HariLibur::query()->count())->toBe(1);

    // Sesi baru tidak terbentuk lagi pada hari itu.
    expect(app(BentukSesiHarian::class)->jalankan(SENIN_UJI))->toBe(0);
});

it('membatalkan hari libur membentuk kembali sesi untuk tanggal mendatang', function () {
    $libur = HariLibur::query()->create(['tanggal' => '2026-12-14']);
    expect(app(BentukSesiHarian::class)->jalankan('2026-12-14'))->toBe(0);

    $dibentuk = app(TandaiHariLibur::class)->batalkan($libur);

    expect($dibentuk)->toBe(1)->and(HariLibur::query()->count())->toBe(0);
});

it('mengganti guru pada jadwal merambat ke sesi mendatang yang belum diisi saja', function () {
    app(BentukSesiHarian::class)->jalankan(SENIN_UJI);
    app(BentukSesiHarian::class)->jalankan('2026-12-14');
    app(BentukSesiHarian::class)->jalankan('2026-11-30');
    $kemarin = SesiPembelajaran::query()->whereDate('tanggal', '2026-11-30')->first();
    $terisi = SesiPembelajaran::query()->whereDate('tanggal', '2026-12-14')->first();
    $terisi->update(['status' => SesiPembelajaran::TERISI]);

    $this->d['jadwal']->update(['guru_id' => $this->d['dewi']->id]);

    expect(SesiPembelajaran::query()->whereDate('tanggal', SENIN_UJI)->value('guru_id_aktual'))->toBe($this->d['dewi']->id)
        ->and($terisi->refresh()->guru_id_aktual)->toBe($this->d['budi']->id)
        ->and($kemarin?->refresh()->guru_id_aktual)->toBe($this->d['budi']->id);
});
