<?php

use App\Actions\Akun\BuatAkunAction;
use App\Enums\Peran;
use App\Enums\TipeAkun;
use App\Models\AuditLog;
use Database\Seeders\PeranDanIzinSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->seed(PeranDanIzinSeeder::class);
});

it('membuat akun dengan password awal acak yang wajib diganti', function () {
    $hasil = app(BuatAkunAction::class)->jalankan('Siti Aminah', '0012345678', TipeAkun::Siswa, [Peran::Siswa]);

    $user = $hasil['user'];

    expect($user->must_change_password)->toBeTrue()
        ->and($user->tipe)->toBe(TipeAkun::Siswa)
        ->and($user->hasRole(Peran::Siswa->value))->toBeTrue()
        ->and(strlen($hasil['passwordAwal']))->toBeGreaterThanOrEqual(8)
        ->and(Hash::check($hasil['passwordAwal'], $user->password))->toBeTrue()
        ->and($user->password)->not->toBe($hasil['passwordAwal'])
        ->and(AuditLog::query()->where('aksi', 'akun.buat')->exists())->toBeTrue();
});

it('password awal berbeda untuk tiap akun', function () {
    $aksi = app(BuatAkunAction::class);

    $a = $aksi->jalankan('Satu', '1111111111', TipeAkun::Siswa);
    $b = $aksi->jalankan('Dua', '2222222222', TipeAkun::Siswa);

    expect($a['passwordAwal'])->not->toBe($b['passwordAwal']);
});

it('password awal tidak memuat karakter yang mudah tertukar', function () {
    $password = app(BuatAkunAction::class)->passwordAcak(200);

    expect($password)->not->toMatch('/[0OIl1]/');
});

it('satu username hanya untuk satu akun', function () {
    $aksi = app(BuatAkunAction::class);
    $aksi->jalankan('Orang Tua A', '0012345', TipeAkun::OrangTua, [Peran::OrangTua]);

    expect(fn () => $aksi->jalankan('Orang Tua B', '0012345', TipeAkun::OrangTua))
        ->toThrow(QueryException::class);
});
