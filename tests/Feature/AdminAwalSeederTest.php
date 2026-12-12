<?php

use App\Models\User;
use Database\Seeders\AdminAwalSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PeranDanIzinSeeder;
use Illuminate\Support\Facades\Hash;

beforeEach(fn () => $this->seed(PeranDanIzinSeeder::class));

it('membuat Super Admin awal yang wajib ganti password, dengan password berupa hash bcrypt', function () {
    $this->seed(AdminAwalSeeder::class);

    $admin = User::query()->where('username', AdminAwalSeeder::USERNAME)->firstOrFail();

    expect($admin->email)->toBe(AdminAwalSeeder::EMAIL)
        ->and($admin->hasRole('super_admin'))->toBeTrue()
        ->and($admin->must_change_password)->toBeTrue()
        ->and($admin->getRawOriginal('password'))->toStartWith('$2y$10$')
        ->and(password_get_info($admin->getRawOriginal('password'))['algoName'])->toBe('bcrypt')
        // tidak ada password mudah ditebak
        ->and(Hash::check('password', $admin->getRawOriginal('password')))->toBeFalse()
        ->and(Hash::check('diganti-di-bawah', $admin->getRawOriginal('password')))->toBeFalse();
});

it('aman dijalankan ulang dan tidak me-reset password yang sudah diganti', function () {
    $this->seed(AdminAwalSeeder::class);
    $admin = User::query()->where('username', AdminAwalSeeder::USERNAME)->firstOrFail();
    $admin->forceFill(['password' => 'PasswordBaruSaya123', 'must_change_password' => false])->save();

    $this->seed(AdminAwalSeeder::class);

    expect(User::query()->where('username', AdminAwalSeeder::USERNAME)->count())->toBe(1)
        ->and(Hash::check('PasswordBaruSaya123', $admin->fresh()->password))->toBeTrue()
        ->and($admin->fresh()->must_change_password)->toBeFalse();
});

it('DatabaseSeeder membuat peran sekaligus admin awal', function () {
    $this->seed(DatabaseSeeder::class);

    expect(User::query()->where('username', AdminAwalSeeder::USERNAME)->first()?->hasRole('super_admin'))->toBeTrue();
});
