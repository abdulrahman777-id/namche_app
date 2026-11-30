<?php

use App\Actions\Impor\AjukanPenerapanImpor;
use App\Actions\Impor\BuatPratinjauImpor;
use App\Enums\JenisImpor;
use App\Models\Impor;
use App\Models\Kelas;
use App\Models\OrangTua;
use App\Models\PasswordAwal;
use App\Models\Rombel;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Database\Seeders\PeranDanIzinSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Support\BerkasDapodik;

beforeEach(function () {
    Storage::fake('local');
    $this->seed(PeranDanIzinSeeder::class);
    $this->tahunAjaran = TahunAjaran::query()->create([
        'nama' => '2026/2027', 'tanggal_mulai' => '2026-07-13', 'tanggal_selesai' => '2027-06-26', 'aktif' => true,
    ]);
});

/** @param list<array<string, mixed>> $baris */
function pratinjauSiswa(array $baris, int $judul = 4): Impor
{
    $path = 'impor/siswa-'.uniqid().'.xlsx';
    BerkasDapodik::buat(Storage::disk('local')->path($path), JenisImpor::Siswa, $baris, $judul);

    return app(BuatPratinjauImpor::class)->jalankan($path, 'siswa.xlsx', JenisImpor::Siswa);
}

function terapkanSiswa(Impor $impor): Impor
{
    return app(AjukanPenerapanImpor::class)->jalankan($impor)->refresh();
}

function siswaContoh(array $ubah = []): array
{
    return array_merge([
        'Nama' => 'Ani Lestari', 'NISN' => '0012345678', 'NIPD' => '24001', 'NIK' => '3471000000009991',
        'JK' => 'P', 'Tempat Lahir' => 'Yogyakarta', 'Tanggal Lahir' => '2010-05-01', 'Agama' => 'Islam',
        'Alamat' => 'Jl. Mawar 3', 'RT' => '04', 'RW' => '05', 'Dusun' => 'Mawar', 'Kelurahan' => 'Contoh', 'Kecamatan' => 'Umbulharjo',
        'HP' => null, 'Data Ayah|Nama' => 'Joko', 'Data Ayah|Pekerjaan' => 'Wiraswasta', 'Data Ayah|Penghasilan' => '5000000',
        'Data Ibu|Nama' => 'Sari', 'Data Ibu|Pekerjaan' => 'Guru', 'Data Ibu|Penghasilan' => '4000000',
        'Data Wali|Nama' => null, 'Data Wali|Pekerjaan' => null,
        'Rombel Saat Ini' => 'X E-1', 'Sekolah Asal' => 'SMP Contoh 1', 'No Rekening' => '55555',
    ], $ubah);
}

function duaSiswa(): array
{
    return [
        siswaContoh(),
        siswaContoh(['Nama' => 'Budi Hartono', 'NISN' => '0012345679', 'NIPD' => '24002', 'NIK' => '3471000000009992', 'JK' => 'L',
            'Rombel Saat Ini' => 'XI F-2', 'Data Ayah|Nama' => null, 'Data Wali|Nama' => 'Pakde Slamet', 'Data Wali|Pekerjaan' => 'Petani']),
    ];
}

it('gagal dengan pesan jelas bila belum ada tahun ajaran aktif', function () {
    TahunAjaran::query()->update(['aktif' => false]);

    $impor = pratinjauSiswa([siswaContoh()]);

    expect($impor->status)->toBe('gagal')->and($impor->pesan_gagal)->toContain('tahun ajaran aktif');
});

it('pratinjau melaporkan jumlah dan kelas baru tanpa menyimpan data', function () {
    $impor = pratinjauSiswa(duaSiswa());

    expect($impor->ringkasan['baru'])->toBe(2)
        ->and($impor->ringkasan['kelas_baru'])->toEqualCanonicalizing(['X E-1', 'XI F-2'])
        ->and(Siswa::query()->count())->toBe(0)
        ->and(Kelas::query()->count())->toBe(0)
        ->and(User::query()->count())->toBe(0);
});

it('membaca header dua tingkat dengan grup Data Ayah, Data Ibu, dan Data Wali', function () {
    terapkanSiswa(pratinjauSiswa(duaSiswa()));

    $ani = Siswa::query()->where('nisn', '0012345678')->first();
    $budi = Siswa::query()->where('nisn', '0012345679')->first();

    $peta = fn (Siswa $siswa) => $siswa->orangTua->mapWithKeys(fn ($o) => [$o->hubungan->value => $o->nama])->all();

    expect($peta($ani))->toEqual(['ibu' => 'Sari', 'ayah' => 'Joko'])
        ->and($peta($budi))->toEqual(['ibu' => 'Sari', 'wali' => 'Pakde Slamet']);
});

it('menyimpan NISN sebagai teks 10 digit dan menambah nol yang hilang', function () {
    terapkanSiswa(pratinjauSiswa([siswaContoh(['NISN' => 12345678])])); // angka di Excel kehilangan nol

    expect(Siswa::query()->first()->nisn)->toBe('0012345678');
});

it('menerapkan impor: siswa, kelas, rombel, orang tua, dan akun', function () {
    $impor = terapkanSiswa(pratinjauSiswa(duaSiswa()));

    expect($impor->status)->toBe('selesai')
        ->and($impor->ringkasan['baru'])->toBe(2)
        ->and($impor->ringkasan['akun_dibuat'])->toBe(4);

    $kelas = Kelas::query()->orderBy('nama')->get();
    expect($kelas->pluck('nama')->all())->toBe(['X E-1', 'XI F-2'])
        ->and($kelas->pluck('tingkat')->all())->toBe([10, 11])
        ->and($kelas->every(fn ($k) => $k->tahun_ajaran_id === $this->tahunAjaran->id))->toBeTrue();

    $ani = Siswa::query()->where('nisn', '0012345678')->first();
    expect($ani->tanggal_lahir->toDateString())->toBe('2010-05-01')
        ->and($ani->jk)->toBe('P')
        ->and($ani->rombelAktif->kelas->nama)->toBe('X E-1');

    $akunSiswa = User::query()->find($ani->user_id);
    expect($akunSiswa->username)->toBe('0012345678')
        ->and($akunSiswa->hasRole('siswa'))->toBeTrue()
        ->and($akunSiswa->must_change_password)->toBeTrue();
});

it('satu NIS = satu akun orang tua yang dibagi semua orang tua siswa', function () {
    terapkanSiswa(pratinjauSiswa([siswaContoh()]));

    $ani = Siswa::query()->first();
    $akunIds = $ani->orangTua->pluck('user_id')->unique();

    expect($akunIds)->toHaveCount(1);

    $akun = User::query()->find($akunIds->first());
    expect($akun->username)->toBe('24001')
        ->and($akun->hasRole('orang_tua'))->toBeTrue()
        ->and(User::query()->where('username', '24001')->count())->toBe(1);
});

it('menyimpan password awal terenkripsi dikelompokkan per kelas', function () {
    terapkanSiswa(pratinjauSiswa([siswaContoh()]));

    $kelompok = PasswordAwal::query()->pluck('kelompok')->unique()->all();
    $mentah = DB::table('password_awal')->value('password');

    expect($kelompok)->toBe(['X E-1'])
        ->and(PasswordAwal::query()->count())->toBe(2)
        ->and($mentah)->not->toBe(PasswordAwal::query()->first()->password);
});

it('siswa tanpa NIS ditandai dan tidak dibuatkan akun orang tua', function () {
    $impor = terapkanSiswa(pratinjauSiswa([siswaContoh(['NIPD' => null])]));

    $siswa = Siswa::query()->first();
    expect($impor->ringkasan['tanpa_nis'])->toBe(1)
        ->and($impor->ringkasan['baru'])->toBe(1)
        ->and($siswa->user_id)->not->toBeNull()
        ->and($siswa->orangTua->pluck('user_id')->filter()->count())->toBe(0)
        ->and(collect($impor->masalah)->pluck('pesan')->join(' '))->toContain('tanpa NIS');
});

it('akun orang tua dibuat setelah NIS diisi pada impor berikutnya', function () {
    terapkanSiswa(pratinjauSiswa([siswaContoh(['NIPD' => null])]));

    terapkanSiswa(pratinjauSiswa([siswaContoh(['NIPD' => '24001'])]));

    $siswa = Siswa::query()->first();
    expect($siswa->nis)->toBe('24001')
        ->and($siswa->orangTua->pluck('user_id')->filter()->unique())->toHaveCount(1);
});

it('idempotent: impor ulang file yang sama tidak mengubah jumlah data', function () {
    terapkanSiswa(pratinjauSiswa(duaSiswa()));
    $hitung = fn () => [
        Siswa::query()->count(), Kelas::query()->count(), Rombel::query()->count(),
        OrangTua::query()->count(), User::query()->count(),
    ];
    $sebelum = $hitung();

    $ulang = terapkanSiswa(pratinjauSiswa(duaSiswa()));

    expect($ulang->ringkasan['baru'])->toBe(0)
        ->and($ulang->ringkasan['berubah'])->toBe(0)
        ->and($ulang->ringkasan['tetap'])->toBe(2)
        ->and($ulang->ringkasan['akun_dibuat'])->toBe(0)
        ->and($hitung())->toBe($sebelum);
});

it('pindah rombel pada impor ulang menutup penempatan lama dan menyimpan riwayat', function () {
    terapkanSiswa(pratinjauSiswa([siswaContoh()]));

    $pratinjau = pratinjauSiswa([siswaContoh(['Rombel Saat Ini' => 'X E-2'])]);
    expect($pratinjau->ringkasan['berubah'])->toBe(1);
    terapkanSiswa($pratinjau);

    $siswa = Siswa::query()->first();
    $riwayat = Rombel::query()->where('siswa_id', $siswa->id)->orderBy('id')->get();

    expect($riwayat)->toHaveCount(2)
        ->and($riwayat[0]->tanggal_selesai)->not->toBeNull()
        ->and($riwayat[1]->tanggal_selesai)->toBeNull()
        ->and($siswa->rombelAktif->kelas->nama)->toBe('X E-2');
});

it('menandai NISN tidak valid atau kembar sebagai bermasalah', function () {
    $impor = pratinjauSiswa([
        siswaContoh(),
        siswaContoh(['Nama' => 'NISN pendek', 'NISN' => '12345678901', 'NIPD' => '1']),
        siswaContoh(['Nama' => 'NISN kosong', 'NISN' => null, 'NIPD' => '2']),
        siswaContoh(['Nama' => 'NISN kembar', 'NISN' => '0012345678', 'NIPD' => '3']),
    ]);

    expect($impor->ringkasan['baru'])->toBe(1)
        ->and($impor->ringkasan['bermasalah'])->toBe(3);
});

it('peringatan bila NIS dipakai akun lain, siswa tetap diimpor', function () {
    User::factory()->create(['username' => '24001']);

    $impor = terapkanSiswa(pratinjauSiswa([siswaContoh()]));

    expect(Siswa::query()->count())->toBe(1)
        ->and(collect($impor->masalah)->pluck('pesan')->join(' '))->toContain('sudah dipakai akun lain');
});

it('tidak menyimpan kolom sensitif (penghasilan, rekening)', function () {
    terapkanSiswa(pratinjauSiswa([siswaContoh()]));

    $nilai = json_encode([Siswa::query()->first()->getAttributes(), OrangTua::query()->get()->toArray()]);

    expect($nilai)->not->toContain('5000000')->and($nilai)->not->toContain('55555');
});

it('gagal diproses per baris bila tingkat kelas tidak dikenali, baris lain lanjut', function () {
    $impor = terapkanSiswa(pratinjauSiswa([
        siswaContoh(),
        siswaContoh(['Nama' => 'Kelas aneh', 'NISN' => '0012345679', 'NIPD' => '24002', 'Rombel Saat Ini' => 'Kelas Misterius']),
    ]));

    expect($impor->ringkasan['baru'])->toBe(1)
        ->and($impor->ringkasan['bermasalah'])->toBe(1)
        ->and(Siswa::query()->count())->toBe(1);
});

it('hanya membentuk kelas pada tahun ajaran aktif', function () {
    terapkanSiswa(pratinjauSiswa([siswaContoh()]));

    $lama = $this->tahunAjaran;
    $lama->update(['aktif' => false]);
    $baru = TahunAjaran::query()->create(['nama' => '2027/2028', 'tanggal_mulai' => '2027-07-12', 'tanggal_selesai' => '2028-06-24', 'aktif' => true]);

    terapkanSiswa(pratinjauSiswa([siswaContoh(['Rombel Saat Ini' => 'XI F-1'])]));

    expect(Kelas::query()->where('tahun_ajaran_id', $baru->id)->pluck('nama')->all())->toBe(['XI F-1'])
        ->and(Kelas::query()->where('tahun_ajaran_id', $lama->id)->pluck('nama')->all())->toBe(['X E-1']);
});
