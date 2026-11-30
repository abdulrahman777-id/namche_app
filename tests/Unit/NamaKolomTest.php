<?php

use App\Imports\Dapodik\NamaKolom;
use App\Imports\Dapodik\SaranRole;
use App\Models\Kelas;

it('menormalkan nama header', function () {
    expect(NamaKolom::normal(' Desa/Kelurahan '))->toBe('desa kelurahan')
        ->and(NamaKolom::normal('Data  Ayah|Nama'))->toBe('data ayah nama')
        ->and(NamaKolom::normal(null))->toBe('');
});

it('mengubah angka sel menjadi teks tanpa notasi ilmiah', function () {
    expect(NamaKolom::teks(3471000000000001.0))->toBe('3471000000000001')
        ->and(NamaKolom::teks(12))->toBe('12')
        ->and(NamaKolom::teks('  '))->toBeNull()
        ->and(NamaKolom::teks('-'))->toBeNull()
        ->and(NamaKolom::teks(null))->toBeNull();
});

it('menambah nol di depan angka yang terlalu pendek', function () {
    expect(NamaKolom::angkaTeks(12345678, 10))->toBe('0012345678')
        ->and(NamaKolom::angkaTeks('0012345678', 10))->toBe('0012345678')
        ->and(NamaKolom::angkaTeks('ABC', 10))->toBe('ABC');
});

it('membaca berbagai format tanggal', function () {
    expect(NamaKolom::tanggal('2010-05-01'))->toBe('2010-05-01')
        ->and(NamaKolom::tanggal('01-05-2010'))->toBe('2010-05-01')
        ->and(NamaKolom::tanggal('1/5/2010'))->toBe('2010-05-01')
        ->and(NamaKolom::tanggal(new DateTimeImmutable('2010-05-01')))->toBe('2010-05-01')
        ->and(NamaKolom::tanggal('31-02-2010'))->toBeNull()
        ->and(NamaKolom::tanggal('bukan tanggal'))->toBeNull()
        ->and(NamaKolom::tanggal(null))->toBeNull();
});

it('membaca jenis kelamin', function () {
    expect(NamaKolom::jenisKelamin('L'))->toBe('L')
        ->and(NamaKolom::jenisKelamin('Perempuan'))->toBe('P')
        ->and(NamaKolom::jenisKelamin('laki-laki'))->toBe('L')
        ->and(NamaKolom::jenisKelamin('?'))->toBeNull()
        ->and(NamaKolom::jenisKelamin(null))->toBeNull();
});

it('menentukan tingkat dari nama rombel', function () {
    expect(Kelas::tingkatDariNama('X E-1'))->toBe(10)
        ->and(Kelas::tingkatDariNama('XI F-3'))->toBe(11)
        ->and(Kelas::tingkatDariNama('XII F-8'))->toBe(12)
        ->and(Kelas::tingkatDariNama('xii f-1'))->toBe(12)
        ->and(Kelas::tingkatDariNama('Kelas Misterius'))->toBeNull();
});

it('menyarankan role dari tugas tambahan', function () {
    expect(SaranRole::dari('Wali Kelas'))->toBe(['wali_kelas'])
        ->and(SaranRole::dari('Waka Kurikulum'))->toBe(['waka:kurikulum'])
        ->and(SaranRole::dari('Wakil Kepala Sekolah Bidang Sarpras'))->toBe(['waka:sarpras'])
        ->and(SaranRole::dari('Kepala Sekolah'))->toBe(['kepala_sekolah'])
        ->and(SaranRole::dari('Guru BK'))->toBe(['guru_bk'])
        ->and(SaranRole::dari('Pembina OSIS'))->toBe([])
        ->and(SaranRole::dari(null))->toBe([]);
});
