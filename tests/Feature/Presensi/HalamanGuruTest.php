<?php

use App\Enums\Peran;
use App\Livewire\Guru\IsiSesi;
use App\Models\Presensi;
use App\Models\Rombel;
use App\Models\SesiPembelajaran;
use App\Models\Siswa;
use Database\Seeders\PeranDanIzinSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

require_once __DIR__.'/DasarPresensi.php';

beforeEach(function () {
    $this->seed(PeranDanIzinSeeder::class);
    $this->d = siapkanPresensi();
});

afterEach(fn () => Carbon::setTestNow());

it('menampilkan sesi mengajar guru hari ini dan membentuknya bila scheduler belum berjalan', function () {
    SesiPembelajaran::query()->delete();

    $this->actingAs($this->d['userBudi'])->get(route('guru.sesi'))
        ->assertOk()
        ->assertSee('X E-1')->assertSee('Matematika')->assertSee('Belum diisi')->assertSee('Hari ini');

    expect(SesiPembelajaran::query()->count())->toBe(1);
});

it('tidak menampilkan sesi milik guru lain', function () {
    $this->actingAs($this->d['userDewi'])->get(route('guru.sesi'))->assertOk()->assertSee('Tidak ada sesi mengajar')->assertDontSee('X E-1');
});

it('menampilkan sesi kemarin yang masih dalam batas pengisian', function () {
    waktuUji('2026-12-08', '08:00:00'); // Selasa; sesi Senin masih dalam H+1

    $this->actingAs($this->d['userBudi'])->get(route('guru.sesi'))->assertOk()->assertSee('Matematika');
});

it('halaman sesi hanya untuk guru yang terhubung dengan data guru', function () {
    $this->actingAs(akun(Peran::Siswa))->get(route('guru.sesi'))->assertForbidden();
    $this->actingAs(akun(Peran::Guru))->get(route('guru.sesi'))->assertForbidden(); // peran guru tanpa data guru
    $this->post('/keluar');
    auth()->logout();
    $this->get(route('guru.sesi'))->assertRedirect(route('masuk'));
});

it('formulir presensi memuat semua siswa dengan bawaan hadir', function () {
    $t = Livewire::actingAs($this->d['userBudi'])->test(IsiSesi::class, ['sesi' => $this->d['sesi']]);

    expect($t->get('status'))->toHaveCount(5)
        ->and(collect($t->get('status'))->unique()->values()->all())->toBe(['hadir']);

    $t->assertSee('Ani')->assertSee('Eka')->assertSee('Simpan &amp; selesai', false);
});

it('menyimpan presensi dan jurnal dari formulir', function () {
    $budi = $this->d['siswa']['Budi']->id;

    Livewire::actingAs($this->d['userBudi'])
        ->test(IsiSesi::class, ['sesi' => $this->d['sesi']])
        ->set("status.{$budi}", 'sakit')
        ->set("keterangan.{$budi}", 'Demam')
        ->set('materi', 'Persamaan linear')
        ->set('kegiatan', 'Latihan soal')
        ->call('simpan')
        ->assertHasNoErrors()
        ->assertSee('Presensi dan jurnal tersimpan');

    $p = Presensi::query()->where('siswa_id', $budi)->first();
    expect($p->status->value)->toBe('sakit')->and($p->keterangan)->toBe('Demam')
        ->and(Presensi::query()->count())->toBe(5)
        ->and($this->d['sesi']->refresh()->status)->toBe('terisi');
});

it('menandai selesai memerlukan materi dan kemajuan kelas', function () {
    $t = Livewire::actingAs($this->d['userBudi'])->test(IsiSesi::class, ['sesi' => $this->d['sesi']]);

    $t->call('simpanDanSelesai')->assertHasErrors(['materi']);
    expect($this->d['sesi']->refresh()->status)->toBe('belum');

    $t->set('materi', 'Bab 1')->call('simpanDanSelesai')->assertHasErrors(['kemajuan_kelas']);
    expect($this->d['sesi']->refresh()->status)->toBe('belum');

    $t->set('kemajuan_kelas', 'Sampai bab 1')->call('simpanDanSelesai')->assertHasNoErrors()->assertSee('Sesi ditandai selesai');
    expect($this->d['sesi']->refresh()->status)->toBe('selesai');
});

it('memuat kembali data yang sudah tersimpan', function () {
    $ani = $this->d['siswa']['Ani']->id;
    Livewire::actingAs($this->d['userBudi'])->test(IsiSesi::class, ['sesi' => $this->d['sesi']])
        ->set("status.{$ani}", 'alpa')->set('materi', 'Bab 1')->call('simpan');

    // Pada permintaan sungguhan model sesi selalu diambil ulang dari basis data.
    $t = Livewire::actingAs($this->d['userBudi'])->test(IsiSesi::class, ['sesi' => $this->d['sesi']->fresh()]);

    expect($t->get("status.{$ani}"))->toBe('alpa')->and($t->get('materi'))->toBe('Bab 1');
});

it('tombol setel semua hadir mengembalikan status bawaan', function () {
    $ani = $this->d['siswa']['Ani']->id;

    $t = Livewire::actingAs($this->d['userBudi'])->test(IsiSesi::class, ['sesi' => $this->d['sesi']])
        ->set("status.{$ani}", 'alpa')->call('semuaHadir');

    expect($t->get("status.{$ani}"))->toBe('hadir');
});

it('guru lain tidak dapat membuka formulir sesi', function () {
    Livewire::actingAs($this->d['userDewi'])->test(IsiSesi::class, ['sesi' => $this->d['sesi']])->assertForbidden();
});

it('wali kelas dapat melihat formulir tetapi hanya-baca tanpa tombol simpan', function () {
    Livewire::actingAs($this->d['userSiti'])->test(IsiSesi::class, ['sesi' => $this->d['sesi']])
        ->assertOk()
        ->assertSee('tampilan hanya-baca')
        ->assertDontSee('Simpan &amp; selesai', false);
});

it('setelah batas pengisian formulir menjadi hanya-baca dan penyimpanan ditolak', function () {
    waktuUji('2026-12-10', '08:00:00');

    $t = Livewire::actingAs($this->d['userBudi'])->test(IsiSesi::class, ['sesi' => $this->d['sesi']])
        ->assertSee('Batas pengisian oleh guru sudah lewat')
        ->assertDontSee('Simpan &amp; selesai', false);

    $t->call('simpan')->assertHasErrors(['sesi']);
    expect(Presensi::query()->count())->toBe(0);
});

it('uji beban sederhana: halaman presensi 36 siswa memakai sedikit kueri dan cepat', function () {
    foreach (range(1, 31) as $i) {
        $s = Siswa::query()->create(['nama' => "Siswa {$i}", 'nisn' => '98000000'.str_pad((string) $i, 2, '0', STR_PAD_LEFT)]);
        Rombel::query()->create(['kelas_id' => $this->d['k1']->id, 'siswa_id' => $s->id, 'tanggal_mulai' => '2026-07-13']);
    }

    // Buka halaman (permintaan HTTP penuh).
    DB::flushQueryLog();
    DB::enableQueryLog();
    $mulai = microtime(true);
    $this->actingAs($this->d['userBudi'])->get(route('guru.sesi.isi', $this->d['sesi']))->assertOk()->assertSee('Siswa 31');
    $bukaMs = (microtime(true) - $mulai) * 1000;
    $kueriBuka = count(DB::getQueryLog());

    // Simpan semua (komponen Livewire).
    DB::flushQueryLog();
    $t = Livewire::actingAs($this->d['userBudi'])->test(IsiSesi::class, ['sesi' => $this->d['sesi']]);
    $mulai = microtime(true);
    $t->set('materi', 'Bab 1')->call('simpan')->assertHasNoErrors();
    $simpanMs = (microtime(true) - $mulai) * 1000;
    $kueriSimpan = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect(Presensi::query()->count())->toBe(36)
        ->and($kueriBuka)->toBeLessThan(32) // +1: kelompok agama jadwal untuk daftar siswa
        ->and($kueriSimpan)->toBeLessThan(50)
        ->and($bukaMs)->toBeLessThan(2000)
        ->and($simpanMs)->toBeLessThan(2000);
});
