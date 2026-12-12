<?php

use App\Actions\Impor\AjukanPenerapanImpor;
use App\Actions\Impor\BuatPratinjauImpor;
use App\Enums\JenisImpor;
use App\Models\AuditLog;
use App\Models\Guru;
use App\Models\Impor;
use App\Models\PasswordAwal;
use App\Models\User;
use Database\Seeders\PeranDanIzinSeeder;
use Illuminate\Support\Facades\Storage;
use Tests\Support\BerkasDapodik;

beforeEach(function () {
    Storage::fake('local');
    $this->seed(PeranDanIzinSeeder::class);
});

/** @param list<array<string, mixed>> $baris */
function pratinjauGuru(array $baris, int $judul = 4, bool $balik = false): Impor
{
    $path = 'impor/guru-'.uniqid().'.xlsx';
    BerkasDapodik::buat(Storage::disk('local')->path($path), JenisImpor::Guru, $baris, $judul, $balik);

    return app(BuatPratinjauImpor::class)->jalankan($path, 'guru.xlsx', JenisImpor::Guru);
}

function terapkanImpor(Impor $impor): Impor
{
    return app(AjukanPenerapanImpor::class)->jalankan($impor)->refresh();
}

function guruContoh(array $ubah = []): array
{
    return array_merge([
        'Nama' => 'Budi Santoso', 'NIK' => '3471000000000001', 'NIP' => '198001012005011001',
        'JK' => 'L', 'Tempat Lahir' => 'Yogyakarta', 'Tanggal Lahir' => '01-01-1980',
        'Status Kepegawaian' => 'PNS', 'Jenis PTK' => 'Guru Mapel', 'Tugas Tambahan' => 'Wali Kelas X E-1',
        'Alamat Jalan' => 'Jl. Contoh 1', 'RT' => '01', 'RW' => '02', 'Desa/Kelurahan' => 'Contoh', 'Kecamatan' => 'Umbulharjo',
        'HP' => '081200000001', 'Email' => 'budi@contoh.sch.id',
        'NPWP' => '99.999.999.9-999.000', 'Nomor Rekening' => '1234567890',
    ], $ubah);
}

it('pratinjau menghitung baris baru tanpa menyimpan data', function () {
    $impor = pratinjauGuru([guruContoh(), guruContoh(['Nama' => 'Siti', 'NIK' => '3471000000000002', 'NIP' => null, 'Email' => null, 'Tugas Tambahan' => null])]);

    expect($impor->status)->toBe('pratinjau')
        ->and($impor->ringkasan['total'])->toBe(2)
        ->and($impor->ringkasan['baru'])->toBe(2)
        ->and($impor->ringkasan['tetap'])->toBe(0)
        ->and(Guru::query()->count())->toBe(0)
        ->and(User::query()->count())->toBe(0);
});

it('membaca header di baris ke-5 maupun di posisi lain', function () {
    foreach ([4, 2, 7] as $judul) {
        $impor = pratinjauGuru([guruContoh(['NIK' => '34710000000000'.$judul.'0'])], judul: $judul);
        expect($impor->ringkasan['baru'])->toBe(1, "judul={$judul}");
    }
});

it('mencocokkan kolom berdasarkan nama header, bukan urutan', function () {
    $impor = pratinjauGuru([guruContoh()], balik: true);

    terapkanImpor($impor);

    $guru = Guru::query()->first();
    expect($guru->nama)->toBe('Budi Santoso')
        ->and($guru->nik)->toBe('3471000000000001')
        ->and($guru->email)->toBe('budi@contoh.sch.id');
});

it('menerapkan impor: membuat guru, akun, dan password awal', function () {
    $impor = terapkanImpor(pratinjauGuru([guruContoh()]));

    expect($impor->status)->toBe('selesai')
        ->and($impor->path)->toBeNull()
        ->and($impor->ringkasan['baru'])->toBe(1)
        ->and($impor->ringkasan['akun_dibuat'])->toBe(1);

    $guru = Guru::query()->first();
    expect($guru->nip)->toBe('198001012005011001')
        ->and($guru->tanggal_lahir->toDateString())->toBe('1980-01-01')
        ->and($guru->jk)->toBe('L')
        ->and($guru->alamat)->toContain('Jl. Contoh 1')->toContain('RT 01');

    $user = User::query()->find($guru->user_id);
    expect($user->username)->toBe('198001012005011001')
        ->and($user->hasRole('guru'))->toBeTrue()
        ->and($user->must_change_password)->toBeTrue()
        ->and(PasswordAwal::query()->where('user_id', $user->id)->exists())->toBeTrue();
});

it('menghapus berkas Excel setelah diterapkan', function () {
    $impor = pratinjauGuru([guruContoh()]);
    $path = $impor->path;
    Storage::disk('local')->assertExists($path);

    terapkanImpor($impor);

    Storage::disk('local')->assertMissing($path);
});

it('tidak menyimpan kolom sensitif (NPWP, rekening)', function () {
    terapkanImpor(pratinjauGuru([guruContoh()]));

    $nilai = json_encode(Guru::query()->first()->getAttributes());

    expect($nilai)->not->toContain('99.999.999.9')->and($nilai)->not->toContain('1234567890');
});

it('idempotent: impor ulang file yang sama tidak mengubah jumlah data', function () {
    $baris = [guruContoh(), guruContoh(['Nama' => 'Siti', 'NIK' => '3471000000000002', 'NIP' => '198502022010012002', 'Email' => 'siti@contoh.sch.id'])];

    terapkanImpor(pratinjauGuru($baris));
    $guru = Guru::query()->count();
    $akun = User::query()->count();

    $ulang = terapkanImpor(pratinjauGuru($baris));

    expect($ulang->ringkasan['baru'])->toBe(0)
        ->and($ulang->ringkasan['berubah'])->toBe(0)
        ->and($ulang->ringkasan['tetap'])->toBe(2)
        ->and($ulang->ringkasan['akun_dibuat'])->toBe(0)
        ->and(Guru::query()->count())->toBe($guru)
        ->and(User::query()->count())->toBe($akun);
});

it('mendeteksi dan menerapkan perubahan data guru', function () {
    terapkanImpor(pratinjauGuru([guruContoh()]));

    $pratinjau = pratinjauGuru([guruContoh(['Tugas Tambahan' => 'Waka Kurikulum', 'HP' => '081299999999'])]);
    expect($pratinjau->ringkasan['berubah'])->toBe(1);

    terapkanImpor($pratinjau);

    expect(Guru::query()->first()->hp)->toBe('081299999999')
        ->and(Guru::query()->count())->toBe(1);
});

it('menandai baris bermasalah dan tetap memproses baris lain', function () {
    $impor = pratinjauGuru([
        guruContoh(),
        guruContoh(['Nama' => 'Tanpa NIK', 'NIK' => null]),
        guruContoh(['Nama' => 'Kembar', 'NIK' => '3471000000000001']),
        guruContoh(['Nama' => null, 'NIK' => '3471000000000009']),
    ]);

    expect($impor->ringkasan['baru'])->toBe(1)
        ->and($impor->ringkasan['bermasalah'])->toBe(3)
        ->and(collect($impor->masalah)->pluck('pesan')->join(' '))
        ->toContain('NIK kosong')->toContain('lebih dari sekali')->toContain('Nama kosong');
});

it('mengabaikan email tidak valid dengan peringatan', function () {
    $impor = pratinjauGuru([guruContoh(['Email' => 'bukan-email'])]);

    expect($impor->ringkasan['peringatan'])->toBe(1)
        ->and($impor->ringkasan['baru'])->toBe(1);

    terapkanImpor($impor);
    expect(Guru::query()->first()->email)->toBeNull();
});

it('guru honor tanpa NIP boleh kosong; akun memakai email', function () {
    terapkanImpor(pratinjauGuru([guruContoh(['NIP' => null, 'NUPTK' => null])]));

    $guru = Guru::query()->first();
    expect($guru->nip)->toBeNull()
        ->and(User::query()->find($guru->user_id)->username)->toBe('budi@contoh.sch.id');
});

it('guru honor/GTT tanpa NIP memakai NUPTK, lalu NIK, sebagai username akun', function () {
    terapkanImpor(pratinjauGuru([
        guruContoh(['NIP' => null, 'NUPTK' => '1234567890123456']),
        guruContoh(['Nama' => 'Siti GTT', 'NIK' => '3471000000000002', 'NIP' => null, 'NUPTK' => null, 'Email' => null]),
    ]));

    expect(User::query()->find(Guru::query()->where('nik', '3471000000000001')->value('user_id'))->username)->toBe('1234567890123456')
        ->and(User::query()->find(Guru::query()->where('nik', '3471000000000002')->value('user_id'))->username)->toBe('3471000000000002');
});

it('memberi usulan role dari Tugas Tambahan tanpa memberikannya', function () {
    $impor = terapkanImpor(pratinjauGuru([
        guruContoh(['Tugas Tambahan' => 'Wali Kelas X E-1']),
        guruContoh(['Nama' => 'Dewi', 'NIK' => '3471000000000003', 'NIP' => '1', 'Email' => 'dewi@contoh.sch.id', 'Tugas Tambahan' => 'Waka Kesiswaan']),
        guruContoh(['Nama' => 'Eko', 'NIK' => '3471000000000004', 'NIP' => '2', 'Email' => 'eko@contoh.sch.id', 'Tugas Tambahan' => 'Guru BK']),
        guruContoh(['Nama' => 'Fani', 'NIK' => '3471000000000005', 'NIP' => '3', 'Email' => 'fani@contoh.sch.id', 'Tugas Tambahan' => null]),
    ]));

    $saran = collect($impor->ringkasan['saran_role'])->mapWithKeys(fn ($s) => [$s['nama'] => $s['saran']]);

    expect($saran['Budi Santoso'])->toBe(['wali_kelas'])
        ->and($saran['Dewi'])->toBe(['waka:kesiswaan'])
        ->and($saran['Eko'])->toBe(['guru_bk'])
        ->and($saran->has('Fani'))->toBeFalse();

    // Hanya role dasar "guru"; role usulan harus dikonfirmasi admin.
    foreach (User::query()->get() as $user) {
        expect($user->getRoleNames()->all())->toBe(['guru']);
    }
});

it('mencatat audit saat impor diterapkan', function () {
    terapkanImpor(pratinjauGuru([guruContoh()]));

    expect(AuditLog::query()->where('aksi', 'impor.terapkan')->exists())->toBeTrue();
});

it('menolak menerapkan impor yang bukan berstatus pratinjau', function () {
    $impor = terapkanImpor(pratinjauGuru([guruContoh()]));

    expect(fn () => app(AjukanPenerapanImpor::class)->jalankan($impor))->toThrow(InvalidArgumentException::class);
});

it('gagal dengan pesan jelas bila file bukan ekspor Dapodik guru', function () {
    $path = 'impor/bukan-guru.xlsx';
    BerkasDapodik::buat(Storage::disk('local')->path($path), JenisImpor::Siswa, []);

    $impor = app(BuatPratinjauImpor::class)->jalankan($path, 'salah.xlsx', JenisImpor::Guru);

    expect($impor->status)->toBe('gagal')->and($impor->pesan_gagal)->toContain('Header tidak ditemukan');
});

it('mengembalikan guru yang sebelumnya dihapus (soft delete)', function () {
    terapkanImpor(pratinjauGuru([guruContoh()]));
    Guru::query()->first()->delete();

    terapkanImpor(pratinjauGuru([guruContoh()]));

    expect(Guru::query()->count())->toBe(1);
});
