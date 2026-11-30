<?php

use App\Livewire\GantiPassword;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

it('memaksa akun dengan password awal ke halaman ganti password', function () {
    $this->actingAs(User::factory()->wajibGantiPassword()->create())
        ->get('/beranda')
        ->assertRedirect(route('password.ganti'));
});

it('tetap mengizinkan halaman ganti password dan keluar bagi akun password awal', function () {
    $user = User::factory()->wajibGantiPassword()->create();

    $this->actingAs($user)->get('/ganti-password')->assertOk();
    $this->actingAs($user)->post('/keluar')->assertRedirect(route('masuk'));
});

it('mengganti password dan membuka kewajiban ganti', function () {
    $user = User::factory()->wajibGantiPassword()->create();

    Livewire::actingAs($user)
        ->test(GantiPassword::class)
        ->set('passwordLama', 'password')
        ->set('passwordBaru', 'rahasia-baru-123')
        ->set('passwordBaru_confirmation', 'rahasia-baru-123')
        ->call('simpan')
        ->assertHasNoErrors()
        ->assertRedirect(route('beranda'));

    $user->refresh();
    expect($user->must_change_password)->toBeFalse()
        ->and(Hash::check('rahasia-baru-123', $user->password))->toBeTrue()
        ->and(AuditLog::query()->where('aksi', 'password.ganti')->exists())->toBeTrue();

    $this->actingAs($user)->get('/beranda')->assertOk();
});

it('menolak password baru kurang dari 8 karakter', function () {
    $user = User::factory()->wajibGantiPassword()->create();

    Livewire::actingAs($user)
        ->test(GantiPassword::class)
        ->set('passwordLama', 'password')
        ->set('passwordBaru', 'pendek1')
        ->set('passwordBaru_confirmation', 'pendek1')
        ->call('simpan')
        ->assertHasErrors(['passwordBaru']);

    expect($user->refresh()->must_change_password)->toBeTrue();
});

it('menolak password lama yang salah', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(GantiPassword::class)
        ->set('passwordLama', 'bukan-password-lama')
        ->set('passwordBaru', 'rahasia-baru-123')
        ->set('passwordBaru_confirmation', 'rahasia-baru-123')
        ->call('simpan')
        ->assertHasErrors(['passwordLama']);
});

it('menolak konfirmasi password yang tidak sama', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(GantiPassword::class)
        ->set('passwordLama', 'password')
        ->set('passwordBaru', 'rahasia-baru-123')
        ->set('passwordBaru_confirmation', 'beda-sekali-123')
        ->call('simpan')
        ->assertHasErrors(['passwordBaru']);
});

it('menolak password baru yang sama dengan password lama', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(GantiPassword::class)
        ->set('passwordLama', 'password')
        ->set('passwordBaru', 'password')
        ->set('passwordBaru_confirmation', 'password')
        ->call('simpan')
        ->assertHasErrors(['passwordBaru']);
});
