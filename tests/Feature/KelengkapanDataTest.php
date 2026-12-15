<?php

use App\Enums\Peran;
use App\Filament\Pages\KelengkapanDataHalaman;
use App\Models\Guru;
use App\Models\JadwalPelajaran;
use App\Models\JamPelajaran;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Rombel;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Models\WaliKelas;
use App\Services\DataInduk\PemeriksaKelengkapanData;
use Database\Seeders\PeranDanIzinSeeder;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(PeranDanIzinSeeder::class);
    Filament::setCurrentPanel('admin');
});

function temuan(string $kode): array
{
    return collect(app(PemeriksaKelengkapanData::class)->periksa())->firstWhere('kode', $kode);
}

it('database kosong: tahun ajaran, semester, jam, dan akun dilaporkan perlu/saran', function () {
    expect(temuan('ta_aktif')['jumlah'])->toBe(1)->and(temuan('jam_ada')['jumlah'])->toBe(1)->and(temuan('super_admin')['jumlah'])->toBe(1)
        ->and(collect(app(PemeriksaKelengkapanData::class)->periksa())->pluck('kode'))->not->toContain('kelas_ada');
});

it('mendeteksi kelas tanpa wali/siswa/jadwal, siswa tanpa kelas/akun/orang tua, dan guru tanpa akun', function () {
    $ta = TahunAjaran::query()->create(['nama' => '2026/2027', 'tanggal_mulai' => '2026-07-13', 'tanggal_selesai' => '2027-06-26', 'aktif' => true]);
    $k1 = Kelas::query()->create(['tahun_ajaran_id' => $ta->id, 'tingkat' => 10, 'nama' => 'X E-1']);
    Kelas::query()->create(['tahun_ajaran_id' => $ta->id, 'tingkat' => 10, 'nama' => 'X E-2']);
    $ani = Siswa::query()->create(['nama' => 'Ani', 'nisn' => '0000000001', 'aktif' => true]);
    Siswa::query()->create(['nama' => 'Budi', 'nisn' => '0000000002', 'aktif' => true]);
    Rombel::query()->create(['kelas_id' => $k1->id, 'siswa_id' => $ani->id, 'tanggal_mulai' => '2026-07-13']);
    $guru = Guru::query()->create(['nama' => 'Guru A', 'nik' => '1']);
    WaliKelas::query()->create(['guru_id' => $guru->id, 'kelas_id' => $k1->id, 'tahun_ajaran_id' => $ta->id]);

    expect(temuan('kelas_tanpa_wali')['contoh'])->toBe(['X E-2'])
        ->and(temuan('kelas_tanpa_siswa')['contoh'])->toBe(['X E-2'])
        ->and(temuan('kelas_tanpa_jadwal')['jumlah'])->toBe(2)
        ->and(temuan('siswa_tanpa_kelas')['contoh'])->toBe(['Budi'])
        ->and(temuan('siswa_tanpa_akun')['jumlah'])->toBe(2)
        ->and(temuan('siswa_tanpa_ortu')['jumlah'])->toBe(2)
        ->and(temuan('guru_tanpa_akun')['contoh'])->toBe(['Guru A'])
        ->and(temuan('piket_kosong')['jumlah'])->toBe(5)
        ->and(temuan('waka_kosong')['jumlah'])->toBe(4);
});

it('jadwal yang memakai jam tidak berlaku pada harinya dilaporkan, dan penugasan dari jadwal dihitung', function () {
    $ta = TahunAjaran::query()->create(['nama' => '2026/2027', 'tanggal_mulai' => '2026-07-13', 'tanggal_selesai' => '2027-06-26', 'aktif' => true]);
    $k = Kelas::query()->create(['tahun_ajaran_id' => $ta->id, 'tingkat' => 10, 'nama' => 'X E-1']);
    $g = Guru::query()->create(['nama' => 'Guru A', 'nik' => '1']);
    $mapel = MataPelajaran::query()->create(['nama' => 'Matematika']);
    $jam = JamPelajaran::query()->create(['urutan' => 2, 'hari_mulai' => 1, 'hari_selesai' => 4, 'jam_mulai' => '07:45', 'jam_selesai' => '08:30', 'jenis' => 'pelajaran']);
    JadwalPelajaran::query()->create(['kelas_id' => $k->id, 'mata_pelajaran_id' => $mapel->id, 'guru_id' => $g->id, 'hari' => 5, 'jam_pelajaran_id' => $jam->id]);

    expect(temuan('jadwal_jam_salah')['jumlah'])->toBe(1)->and(temuan('jadwal_jam_salah')['contoh'])->toBe(['X E-1 Jumat jam ke-2'])
        ->and(temuan('penugasan_belum')['jumlah'])->toBe(1)->and(temuan('kelas_tanpa_jadwal')['jumlah'])->toBe(0);
});

it('halaman hanya untuk pengelola data induk dan menampilkan laporan; perintah data:periksa berhasil/gagal sesuai temuan', function () {
    $guru = User::factory()->create();
    $guru->assignRole(Peran::Guru->value);
    $this->actingAs($guru);
    expect(KelengkapanDataHalaman::canAccess())->toBeFalse();

    $admin = User::factory()->create();
    $admin->assignRole(Peran::AdminTu->value);
    $this->actingAs($admin);
    expect(KelengkapanDataHalaman::canAccess())->toBeTrue();
    Livewire::test(KelengkapanDataHalaman::class)->assertOk()->assertSee('Belum ada tahun ajaran aktif')->assertSee('perlu diperbaiki');

    $this->artisan('data:periksa')->assertFailed();
    $this->artisan('data:periksa', ['--json' => true])->assertFailed();
});
