<?php

use App\Actions\Akademik\AktifkanSemester;
use App\Actions\Akademik\AktifkanTahunAjaran;
use App\Models\AuditLog;
use App\Models\Semester;
use App\Models\TahunAjaran;
use Illuminate\Database\QueryException;

function buatTahunAjaran(string $nama, bool $aktif = false): TahunAjaran
{
    return TahunAjaran::query()->create([
        'nama' => $nama,
        'tanggal_mulai' => '2026-07-13',
        'tanggal_selesai' => '2027-06-26',
        'aktif' => $aktif,
    ]);
}

function buatSemester(TahunAjaran $ta, string $nama): Semester
{
    return Semester::query()->create([
        'tahun_ajaran_id' => $ta->id,
        'nama' => $nama,
        'tanggal_mulai' => '2026-07-13',
        'tanggal_selesai' => '2026-12-19',
    ]);
}

it('hanya satu tahun ajaran yang aktif setelah diaktifkan', function () {
    $lama = buatTahunAjaran('2025/2026', aktif: true);
    $baru = buatTahunAjaran('2026/2027');

    app(AktifkanTahunAjaran::class)->jalankan($baru);

    expect($lama->refresh()->aktif)->toBeFalse()
        ->and($baru->refresh()->aktif)->toBeTrue()
        ->and(TahunAjaran::query()->where('aktif', true)->count())->toBe(1)
        ->and(TahunAjaran::aktif()->nama)->toBe('2026/2027');
});

it('database menolak dua tahun ajaran aktif sekaligus', function () {
    buatTahunAjaran('2025/2026', aktif: true);

    expect(fn () => buatTahunAjaran('2026/2027', aktif: true))->toThrow(QueryException::class);
});

it('mengaktifkan tahun ajaran baru menonaktifkan semester aktif sebelumnya', function () {
    $lama = buatTahunAjaran('2025/2026', aktif: true);
    $semesterLama = buatSemester($lama, 'Genap');
    $semesterLama->update(['aktif' => true]);

    app(AktifkanTahunAjaran::class)->jalankan(buatTahunAjaran('2026/2027'));

    expect(Semester::query()->where('aktif', true)->count())->toBe(0);
});

it('hanya satu semester yang aktif', function () {
    $ta = buatTahunAjaran('2026/2027', aktif: true);
    $ganjil = buatSemester($ta, 'Ganjil');
    $genap = buatSemester($ta, 'Genap');
    $aksi = app(AktifkanSemester::class);

    $aksi->jalankan($ganjil);
    $aksi->jalankan($genap);

    expect($ganjil->refresh()->aktif)->toBeFalse()
        ->and($genap->refresh()->aktif)->toBeTrue()
        ->and(Semester::aktif()->nama)->toBe('Genap');
});

it('menolak mengaktifkan semester dari tahun ajaran yang tidak aktif', function () {
    $ta = buatTahunAjaran('2026/2027');

    expect(fn () => app(AktifkanSemester::class)->jalankan(buatSemester($ta, 'Ganjil')))
        ->toThrow(InvalidArgumentException::class);
});

it('mencatat audit saat tahun ajaran diaktifkan', function () {
    app(AktifkanTahunAjaran::class)->jalankan(buatTahunAjaran('2026/2027'));

    expect(AuditLog::query()->where('aksi', 'tahun_ajaran.aktifkan')->exists())->toBeTrue();
});

it('arsip tahun lalu tetap dapat dilihat setelah pergantian', function () {
    $lama = buatTahunAjaran('2025/2026', aktif: true);
    app(AktifkanTahunAjaran::class)->jalankan(buatTahunAjaran('2026/2027'));

    expect(TahunAjaran::query()->where('nama', '2025/2026')->exists())->toBeTrue()
        ->and($lama->refresh()->aktif)->toBeFalse();
});
