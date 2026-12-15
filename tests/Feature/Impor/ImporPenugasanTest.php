<?php

use App\Actions\Impor\AjukanPenerapanImpor;
use App\Actions\Impor\BuatPratinjauImpor;
use App\Enums\JenisImpor;
use App\Enums\Peran;
use App\Imports\Dapodik\PembacaDapodik;
use App\Imports\Penugasan\TemplatePenugasan;
use App\Models\BidangWaka;
use App\Models\Guru;
use App\Models\Impor;
use App\Models\JadwalPiket;
use App\Models\Kelas;
use App\Models\PenugasanBk;
use App\Models\PenugasanWaka;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Models\WaliKelas;
use Database\Seeders\PeranDanIzinSeeder;
use Illuminate\Support\Facades\Storage;
use Tests\Support\BerkasTemplate;

beforeEach(function () {
    Storage::fake('local');
    $this->seed(PeranDanIzinSeeder::class);
    $this->ta = TahunAjaran::query()->create(['nama' => '2026/2027', 'tanggal_mulai' => '2026-07-13', 'tanggal_selesai' => '2027-06-26', 'aktif' => true]);
    $this->k1 = Kelas::query()->create(['tahun_ajaran_id' => $this->ta->id, 'tingkat' => 10, 'nama' => 'X E-1']);
    $this->k2 = Kelas::query()->create(['tahun_ajaran_id' => $this->ta->id, 'tingkat' => 10, 'nama' => 'X E-2']);
    $this->budi = Guru::query()->create(['nama' => 'Budi Santoso, S.Pd.', 'nik' => '1', 'nip' => '198001012005011001']);
    $this->siti = Guru::query()->create(['nama' => 'Siti Aminah', 'nik' => '2', 'kode_asc' => 'SIT']);
});

function pratinjauTugas(array $baris): Impor
{
    $path = 'impor/tugas-'.uniqid().'.xlsx';
    BerkasTemplate::buat(Storage::disk('local')->path($path), TemplatePenugasan::KOLOM, array_map(
        fn (array $b) => ['Jenis Penugasan' => $b[0], 'Guru' => $b[1], 'Kelas' => $b[2] ?? null, 'Bidang Waka' => $b[3] ?? null, 'Hari Piket' => $b[4] ?? null],
        $baris,
    ));

    return app(BuatPratinjauImpor::class)->jalankan($path, 'tugas.xlsx', JenisImpor::Penugasan);
}

function terapkanTugas(Impor $impor): Impor
{
    return app(AjukanPenerapanImpor::class)->jalankan($impor)->refresh();
}

function pesanTugas(Impor $impor): string
{
    return collect($impor->masalah)->pluck('pesan')->join(' | ');
}

it('pratinjau tidak menyimpan; terapkan membuat wali kelas, BK, waka, dan piket', function () {
    $impor = pratinjauTugas([
        ['Wali Kelas', 'Budi Santoso', 'X E-1'],
        ['Guru BK', 'Siti Aminah', 'X E-1; 10 E-2'],
        ['Waka', 'Budi Santoso', null, 'Kurikulum'],
        ['Guru Piket', 'SIT', null, null, 'Senin; Rabu'],
    ]);
    expect($impor->ringkasan['baru'])->toBe(4)->and($impor->ringkasan['bermasalah'])->toBe(0)->and(WaliKelas::query()->count())->toBe(0);

    terapkanTugas($impor);

    expect(WaliKelas::query()->sole())->guru_id->toBe($this->budi->id)->kelas_id->toBe($this->k1->id)
        ->and(PenugasanBk::query()->where('guru_id', $this->siti->id)->count())->toBe(2)
        ->and(PenugasanWaka::query()->sole()->bidang->nama)->toBe('Kurikulum')
        ->and(JadwalPiket::query()->where('guru_id', $this->siti->id)->pluck('hari')->sort()->values()->all())->toBe([1, 3]);
});

it('Waka Humas dikenali, juga ditulis "Waka Humas"', function () {
    terapkanTugas(pratinjauTugas([['Waka', 'Budi Santoso', null, 'Humas'], ['Waka', 'Siti Aminah', null, 'Waka Humas']]));

    expect(PenugasanWaka::query()->whereHas('bidang', fn ($q) => $q->where('nama', 'Humas'))->count())->toBe(2);
});

it('impor ulang tidak menggandakan', function () {
    $baris = [['Wali Kelas', 'Budi Santoso', 'X E-1'], ['Guru BK', 'Siti Aminah', 'X E-1; X E-2'], ['Waka', 'Siti Aminah', null, 'Kesiswaan'], ['Guru Piket', 'Siti Aminah', null, null, 'Selasa']];
    terapkanTugas(pratinjauTugas($baris));
    $ulang = terapkanTugas(pratinjauTugas($baris));

    expect($ulang->ringkasan['tetap'])->toBe(4)->and($ulang->ringkasan['baru'])->toBe(0)
        ->and(WaliKelas::query()->count())->toBe(1)->and(PenugasanBk::query()->count())->toBe(2)->and(PenugasanWaka::query()->count())->toBe(1)->and(JadwalPiket::query()->count())->toBe(1);
});

it('wali kelas lama diganti, peringatan dicatat, dan peran dicabut/diberikan sesuai penugasan', function () {
    $akunBudi = User::factory()->create();
    $this->budi->update(['user_id' => $akunBudi->id]);
    $akunSiti = User::factory()->create();
    $this->siti->update(['user_id' => $akunSiti->id]);

    terapkanTugas(pratinjauTugas([['Wali Kelas', 'Budi Santoso', 'X E-1']]));
    expect($akunBudi->refresh()->hasRole(Peran::WaliKelas->value))->toBeTrue();

    $ganti = terapkanTugas(pratinjauTugas([['Wali Kelas', 'Siti Aminah', 'X E-1']]));
    expect($ganti->ringkasan['berubah'])->toBe(1)->and($ganti->ringkasan['peringatan'])->toBe(1)->and(pesanTugas($ganti))->toContain('diganti dari Budi Santoso, S.Pd. menjadi Siti Aminah')
        ->and(WaliKelas::query()->sole()->guru_id)->toBe($this->siti->id)
        ->and($akunBudi->refresh()->hasRole(Peran::WaliKelas->value))->toBeFalse()
        ->and($akunSiti->refresh()->hasRole(Peran::WaliKelas->value))->toBeTrue();
});

it('melaporkan jenis, guru, kelas, bidang, dan hari yang salah, juga kelas ganda wali di berkas', function () {
    $impor = pratinjauTugas([
        ['Satpam', 'Budi Santoso'],
        ['Wali Kelas', 'Orang Asing', 'X E-1'],
        ['Wali Kelas', 'Budi Santoso', 'XII Z-9'],
        ['Wali Kelas', 'Budi Santoso', null],
        ['Guru BK', 'Siti Aminah', 'X E-1; X E-9'],
        ['Waka', 'Siti Aminah', null, 'Perpustakaan'],
        ['Guru Piket', 'Siti Aminah', null, null, 'Senin; Hari Kiamat'],
        ['Wali Kelas', 'Budi Santoso', 'X E-1'],
        ['Wali Kelas', 'Siti Aminah', 'X E-1'],
    ]);

    $pesan = pesanTugas($impor);
    expect($impor->ringkasan['baru'])->toBe(1)->and($impor->ringkasan['bermasalah'])->toBe(8)
        ->and($pesan)->toContain('Jenis Penugasan "Satpam" tidak dikenal')->toContain('Guru "Orang Asing" tidak ditemukan')
        ->toContain('Kelas "XII Z-9" tidak ditemukan')->toContain('Kelas kosong')->toContain('Kelas "X E-9" tidak ditemukan')
        ->toContain('Bidang Waka "Perpustakaan" tidak dikenal. Pilihan: Humas, Kesiswaan, Kurikulum, Sarpras')->toContain('Hari "Hari Kiamat" tidak dikenali')
        ->toContain('sudah punya wali di baris');

    terapkanTugas($impor);
    expect(PenugasanBk::query()->count())->toBe(0)->and(JadwalPiket::query()->count())->toBe(0)->and(WaliKelas::query()->count())->toBe(1);
});

it('nama guru ganda ditolak dan gelar boleh dihilangkan atau diganti NIP', function () {
    Guru::query()->create(['nama' => 'Dewi A', 'nik' => '3']);
    Guru::query()->create(['nama' => 'dewi a', 'nik' => '4']);

    $impor = pratinjauTugas([['Waka', 'Dewi A', null, 'Sarpras'], ['Waka', '198001012005011001', null, 'Kurikulum'], ['Waka', 'Budi Santoso', null, 'Waka Sarpras']]);

    expect($impor->ringkasan['baru'])->toBe(2)->and($impor->ringkasan['bermasalah'])->toBe(1)->and(pesanTugas($impor))->toContain('lebih dari satu guru');
});

it('gagal dengan pesan jelas bila belum ada tahun ajaran aktif', function () {
    $this->ta->update(['aktif' => false]);

    $impor = pratinjauTugas([['Waka', 'Budi Santoso', null, 'Kurikulum']]);

    expect($impor->status)->toBe('gagal')->and($impor->pesan_gagal)->toContain('tahun ajaran aktif');
});

it('template dapat diunduh pengelola data induk dan dibaca importer (kosong)', function () {
    $admin = User::factory()->create();
    $admin->assignRole(Peran::AdminTu->value);

    $this->actingAs($admin)->get('/alat/template-penugasan')->assertOk()->assertDownload('template-penugasan.xlsx');

    $path = tempnam(sys_get_temp_dir(), 'tpl').'.xlsx';
    app(TemplatePenugasan::class)->tulis($path);
    expect(iterator_to_array(app(PembacaDapodik::class)->baris($path, JenisImpor::Penugasan)))->toBe([]);
    unlink($path);
    expect(BidangWaka::query()->count())->toBe(4)->and(BidangWaka::query()->where('nama', 'Humas')->exists())->toBeTrue();
});
