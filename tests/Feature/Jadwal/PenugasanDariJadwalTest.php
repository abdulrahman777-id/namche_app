<?php

use App\Actions\Penugasan\BuatPenugasanDariJadwal;
use App\Enums\Peran;
use App\Filament\Resources\GuruMengajars\Pages\ManageGuruMengajars;
use App\Models\GuruMengajar;
use App\Models\JadwalPelajaran;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Models\User;
use Database\Seeders\PeranDanIzinSeeder;
use Filament\Facades\Filament;
use Livewire\Livewire;

require_once __DIR__.'/DasarJadwal.php';

beforeEach(function () {
    $this->d = siapkanJadwal();
    $d = $this->d;
    // Budi: Matematika di X E-1 (2 jam) dan X E-2; Siti: Biologi di X E-1.
    JadwalPelajaran::query()->create(['kelas_id' => $d['k1']->id, 'mata_pelajaran_id' => $d['mtk']->id, 'guru_id' => $d['budi']->id, 'hari' => 1, 'jam_pelajaran_id' => $d['jam'][1]->id]);
    JadwalPelajaran::query()->create(['kelas_id' => $d['k1']->id, 'mata_pelajaran_id' => $d['mtk']->id, 'guru_id' => $d['budi']->id, 'hari' => 2, 'jam_pelajaran_id' => $d['jam'][1]->id]);
    JadwalPelajaran::query()->create(['kelas_id' => $d['k2']->id, 'mata_pelajaran_id' => $d['mtk']->id, 'guru_id' => $d['budi']->id, 'hari' => 1, 'jam_pelajaran_id' => $d['jam'][2]->id]);
    JadwalPelajaran::query()->create(['kelas_id' => $d['k1']->id, 'mata_pelajaran_id' => $d['bio']->id, 'guru_id' => $d['siti']->id, 'hari' => 1, 'jam_pelajaran_id' => $d['jam'][2]->id]);
});

it('menghitung tanpa menulis, lalu membuat satu penugasan per guru-kelas-mapel dan mapel guru', function () {
    $aksi = app(BuatPenugasanDariJadwal::class);

    expect($aksi->hitung())->toBe(['jadwal' => 4, 'penugasan_baru' => 3, 'penugasan_ada' => 0, 'guru_mapel_baru' => 2, 'tanpa_jadwal' => 0])
        ->and(GuruMengajar::query()->count())->toBe(0);

    $aksi->jalankan();

    expect(GuruMengajar::query()->count())->toBe(3)
        ->and($this->d['budi']->mataPelajaran()->pluck('mata_pelajaran.id')->all())->toBe([$this->d['mtk']->id])
        ->and($this->d['siti']->mataPelajaran()->pluck('mata_pelajaran.id')->all())->toBe([$this->d['bio']->id])
        ->and(GuruMengajar::query()->where('guru_id', $this->d['budi']->id)->pluck('kelas_id')->sort()->values()->all())->toBe([$this->d['k1']->id, $this->d['k2']->id]);
});

it('dijalankan ulang tidak menggandakan, tidak menghapus penugasan lain, dan melaporkan yang tanpa jadwal', function () {
    $aksi = app(BuatPenugasanDariJadwal::class);
    $aksi->jalankan();
    GuruMengajar::query()->create(['guru_id' => $this->d['dewi']->id, 'kelas_id' => $this->d['k1']->id, 'mata_pelajaran_id' => $this->d['bio']->id]);

    $ulang = $aksi->jalankan();

    expect($ulang)->toBe(['jadwal' => 4, 'penugasan_baru' => 0, 'penugasan_ada' => 3, 'guru_mapel_baru' => 0, 'tanpa_jadwal' => 1])
        ->and(GuruMengajar::query()->count())->toBe(4);
});

it('hanya jadwal kelas tahun ajaran aktif yang dipakai', function () {
    $lama = TahunAjaran::query()->create(['nama' => '2025/2026', 'tanggal_mulai' => '2025-07-14', 'tanggal_selesai' => '2026-06-27', 'aktif' => false]);
    $kLama = Kelas::query()->create(['tahun_ajaran_id' => $lama->id, 'tingkat' => 10, 'nama' => 'X A-1']);
    JadwalPelajaran::query()->create(['kelas_id' => $kLama->id, 'mata_pelajaran_id' => $this->d['mtk']->id, 'guru_id' => $this->d['dewi']->id, 'hari' => 3, 'jam_pelajaran_id' => $this->d['jam'][1]->id]);

    $h = app(BuatPenugasanDariJadwal::class)->jalankan();

    expect($h['penugasan_baru'])->toBe(3)->and(GuruMengajar::query()->where('kelas_id', $kLama->id)->count())->toBe(0);
});

it('tombol "Buat dari jadwal" di halaman Guru mengajar membuat penugasan; tanpa tahun ajaran aktif ditolak dengan pesan', function () {
    $this->seed(PeranDanIzinSeeder::class);
    Filament::setCurrentPanel('admin');
    $tu = User::factory()->create();
    $tu->assignRole(Peran::AdminTu->value);

    Livewire::actingAs($tu)->test(ManageGuruMengajars::class)->callAction('dari_jadwal')->assertNotified();
    expect(GuruMengajar::query()->count())->toBe(3);

    TahunAjaran::query()->update(['aktif' => false]);
    Livewire::actingAs($tu)->test(ManageGuruMengajars::class)->callAction('dari_jadwal')->assertNotified('Belum ada tahun ajaran aktif.');
    expect(GuruMengajar::query()->count())->toBe(3);
});
