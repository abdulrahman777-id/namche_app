<?php

use App\Enums\Peran;
use App\Models\User;
use Database\Seeders\PeranDanIzinSeeder;
use Illuminate\Support\Facades\Hash;

beforeEach(fn () => $this->seed(PeranDanIzinSeeder::class));

it('membuat Super Admin dengan password awal acak yang wajib diganti dan dapat membuka panel', function () {
    $this->artisan('akun:buat-superadmin', ['nama' => 'Admin Contoh', 'username' => 'admin.sekolah', 'email' => 'Admin@Contoh.sch.id'])
        ->expectsOutputToContain('Akun Super Admin dibuat')->assertSuccessful();

    $user = User::query()->where('username', 'admin.sekolah')->firstOrFail();

    expect($user->hasRole(Peran::SuperAdmin->value))->toBeTrue()
        ->and($user->email)->toBe('admin@contoh.sch.id')
        ->and($user->must_change_password)->toBeTrue()
        ->and($user->canAccessPanel(Filament\Facades\Filament::getPanel('admin')))->toBeTrue()
        ->and(Hash::check('password', $user->password))->toBeFalse();
});

it('menolak username atau email ganda, dan masukan tidak valid', function () {
    $this->artisan('akun:buat-superadmin', ['nama' => 'A', 'username' => 'adm', 'email' => 'a@contoh.sch.id'])->assertSuccessful();

    $this->artisan('akun:buat-superadmin', ['nama' => 'B', 'username' => 'adm', 'email' => 'b@contoh.sch.id'])->expectsOutputToContain('sudah dipakai')->assertFailed();
    $this->artisan('akun:buat-superadmin', ['nama' => 'B', 'username' => 'baru', 'email' => 'A@contoh.sch.id'])->expectsOutputToContain('sudah dipakai')->assertFailed();
    $this->artisan('akun:buat-superadmin', ['nama' => 'B', 'username' => 'a b', 'email' => 'b@contoh.sch.id'])->expectsOutputToContain('Username')->assertFailed();
    $this->artisan('akun:buat-superadmin', ['nama' => 'B', 'username' => 'baru2', 'email' => 'bukan-email'])->expectsOutputToContain('Email')->assertFailed();
    expect(User::count())->toBe(1);
});
