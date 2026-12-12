<?php

use App\Actions\Presensi\SimpanSesiGuru;
use App\Enums\Peran;
use App\Livewire\Beranda;
use App\Livewire\PresensiSaya;
use App\Models\OrangTua;
use App\Models\Rombel;
use App\Models\Siswa;
use Database\Seeders\PeranDanIzinSeeder;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

require_once __DIR__.'/../Izin/DasarIzin.php';

beforeEach(function () {
    $this->seed(PeranDanIzinSeeder::class);
    $this->d = siapkanIzin();
    // Ani: jam 1 alpa; jam 2 sakit; Budi hadir semua.
    app(SimpanSesiGuru::class)->jalankan($this->d['sesi'], $this->d['userBudi'], [$this->d['siswa']['Ani']->id => ['status' => 'alpa', 'keterangan' => 'Tanpa kabar']], ['materi' => 'Aljabar', 'kemajuan_kelas' => 'Bab 1'], true);
    app(SimpanSesiGuru::class)->jalankan($this->d['sesi2'], $this->d['userDewi'], [$this->d['siswa']['Ani']->id => ['status' => 'sakit', 'keterangan' => 'Demam']], ['materi' => 'Sel', 'kemajuan_kelas' => 'Bab 2'], true);
});

afterEach(fn () => Carbon::setTestNow());

it('siswa melihat presensinya sendiri per jam dengan ringkasan bulan', function () {
    Livewire::actingAs($this->d['userAni'])->test(PresensiSaya::class)
        ->assertSee('Desember 2026')->assertSee('Jam 1 · Matematika')->assertSee('Jam 2 · Biologi')
        ->assertSee('Alpa')->assertSee('Sakit')
        ->assertViewHas('data', fn ($d) => $d['ringkasan']['alpa'] === 1 && $d['ringkasan']['sakit'] === 1 && $d['persenHadir'] === 0.0);
});

it('persen hadir menghitung hadir dan terlambat dibagi seluruh jam', function () {
    Livewire::actingAs($this->d['userBudiSiswa'])->test(PresensiSaya::class)
        ->assertViewHas('data', fn ($d) => $d['ringkasan']['hadir'] === 2 && $d['persenHadir'] === 100.0);
});

it('orang tua melihat presensi anaknya', function () {
    Livewire::actingAs($this->d['userOrtuAni'])->test(PresensiSaya::class)
        ->assertSee('Ani')->assertSee('Jam 1 · Matematika')->assertSee('Alpa');
});

it('orang tua dengan dua anak dapat memilih anak, tetapi tidak anak orang lain', function () {
    $adik = Siswa::query()->create(['nama' => 'Adik Ani', 'nisn' => '7777777777']);
    Rombel::query()->create(['kelas_id' => $this->d['k1']->id, 'siswa_id' => $adik->id, 'tanggal_mulai' => '2026-07-13']);
    OrangTua::query()->create(['siswa_id' => $adik->id, 'user_id' => $this->d['userOrtuAni']->id, 'hubungan' => 'ibu', 'nama' => 'Ibu']);

    $halaman = Livewire::actingAs($this->d['userOrtuAni'])->test(PresensiSaya::class)->assertSee('Adik Ani')->assertSee('Ani');
    $halaman->set('siswaId', $adik->id)->assertOk();

    // Mengubah id dari klien ke siswa lain ditolak.
    $halaman->set('siswaId', $this->d['siswa']['Budi']->id)->assertForbidden();
});

it('orang tua tidak dapat melihat anak orang lain', function () {
    Livewire::actingAs($this->d['userOrtuBudi'])->test(PresensiSaya::class)
        ->assertDontSee('Jam 1 · Matematika · Alpa')
        ->assertViewHas('data', fn ($d) => $d['ringkasan']['alpa'] === 0 && $d['ringkasan']['sakit'] === 0);
});

it('akun tanpa data siswa atau tanpa hak ditolak', function () {
    $this->actingAs($this->d['userBudi'])->get(route('presensi.saya'))->assertForbidden();
    $this->actingAs(akun(Peran::OrangTua))->get(route('presensi.saya'))->assertForbidden();
    $this->actingAs(akun(Peran::AdminTu))->get(route('presensi.saya'))->assertForbidden();
});

it('berpindah bulan tetapi tidak melewati bulan berjalan', function () {
    Livewire::actingAs($this->d['userAni'])->test(PresensiSaya::class)
        ->assertSet('bulan', '2026-12')
        ->call('geser', 1)->assertSet('bulan', '2026-12')
        ->call('geser', -1)->assertSet('bulan', '2026-11')->assertSee('Belum ada data presensi pada bulan ini.')
        ->call('geser', 1)->assertSet('bulan', '2026-12');
});

it('bulan yang rusak dari klien kembali ke bulan berjalan', function () {
    Livewire::actingAs($this->d['userAni'])->test(PresensiSaya::class)->set('bulan', 'ngawur')->assertSee('Desember 2026');
});

it('menu Beranda menampilkan Lihat presensi hanya untuk siswa dan orang tua', function () {
    Livewire::actingAs($this->d['userAni'])->test(Beranda::class)->assertSee('Lihat presensi');
    Livewire::actingAs($this->d['userOrtuAni'])->test(Beranda::class)->assertSee('Lihat presensi');
    Livewire::actingAs($this->d['userBudi'])->test(Beranda::class)->assertDontSee('Lihat presensi');
});
