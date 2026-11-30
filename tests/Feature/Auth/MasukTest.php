<?php

use App\Actions\Akun\MasukAction;
use App\Livewire\Masuk;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

it('menampilkan halaman masuk', function () {
    $this->get('/masuk')->assertOk()->assertSee('Username atau email');
});

it('masuk dengan username (NIS/NISN/NIP)', function () {
    $user = User::factory()->create(['username' => '0012345678']);

    Livewire::test(Masuk::class)
        ->set('identitas', '0012345678')
        ->set('password', 'password')
        ->call('masuk')
        ->assertHasNoErrors()
        ->assertRedirect(route('beranda'));

    $this->assertAuthenticatedAs($user);
});

it('menyimpan username dengan angka 0 di depan apa adanya', function () {
    User::factory()->create(['username' => '0012345678']);

    expect(User::query()->where('username', '0012345678')->exists())->toBeTrue()
        ->and(User::query()->where('username', '12345678')->exists())->toBeFalse();
});

it('masuk dengan email tanpa memperhatikan huruf besar/kecil', function () {
    $user = User::factory()->create(['email' => 'guru@contoh.sch.id']);

    Livewire::test(Masuk::class)
        ->set('identitas', 'GURU@Contoh.sch.id')
        ->set('password', 'password')
        ->call('masuk')
        ->assertHasNoErrors();

    $this->assertAuthenticatedAs($user);
});

it('menolak password yang salah dengan pesan umum', function () {
    User::factory()->create(['username' => 'guru1']);

    Livewire::test(Masuk::class)
        ->set('identitas', 'guru1')
        ->set('password', 'salah')
        ->call('masuk')
        ->assertHasErrors(['identitas']);

    $this->assertGuest();
});

it('menolak akun yang tidak ada dengan pesan yang sama', function () {
    Livewire::test(Masuk::class)
        ->set('identitas', 'tidak-ada')
        ->set('password', 'apa-saja')
        ->call('masuk')
        ->assertHasErrors(['identitas']);
});

it('mengarahkan akun dengan password awal ke halaman ganti password', function () {
    User::factory()->wajibGantiPassword()->create(['username' => 'baru1']);

    Livewire::test(Masuk::class)
        ->set('identitas', 'baru1')
        ->set('password', 'password')
        ->call('masuk')
        ->assertRedirect(route('password.ganti'));
});

it('mengunci sementara setelah gagal berulang', function () {
    User::factory()->create(['username' => 'guru2']);
    $aksi = app(MasukAction::class);

    foreach (range(1, MasukAction::MAKS_PERCOBAAN) as $i) {
        try {
            $aksi->jalankan('guru2', 'salah', false, '10.0.0.1');
        } catch (ValidationException) {
        }
    }

    // Password benar pun ditolak selama dikunci.
    try {
        $aksi->jalankan('guru2', 'password', false, '10.0.0.1');
        $this->fail('Seharusnya terkunci.');
    } catch (ValidationException $e) {
        expect($e->errors()['identitas'][0])->toContain('Terlalu banyak percobaan');
    }

    $this->assertGuest();
});

it('tidak mengunci pengguna lain atau alamat IP lain', function () {
    User::factory()->create(['username' => 'guru3']);
    $aksi = app(MasukAction::class);

    foreach (range(1, MasukAction::MAKS_PERCOBAAN) as $i) {
        try {
            $aksi->jalankan('guru3', 'salah', false, '10.0.0.1');
        } catch (ValidationException) {
        }
    }

    $user = $aksi->jalankan('guru3', 'password', false, '10.0.0.2');

    expect($user->username)->toBe('guru3');
});

it('mencatat waktu login terakhir dan audit log', function () {
    $user = User::factory()->create(['username' => 'guru4', 'terakhir_login' => null]);

    app(MasukAction::class)->jalankan('guru4', 'password', false, '10.0.0.3');

    expect($user->refresh()->terakhir_login)->not->toBeNull()
        ->and(AuditLog::query()->where('aksi', 'login')->where('user_id', $user->id)->exists())->toBeTrue();
});

it('mengalihkan tamu ke halaman masuk', function () {
    $this->get('/beranda')->assertRedirect(route('masuk'));
});

it('mengalihkan pengguna yang sudah masuk dari halaman masuk', function () {
    $this->actingAs(User::factory()->create())
        ->get('/masuk')
        ->assertRedirect(route('beranda'));
});

it('keluar mengakhiri sesi dan mencatat audit', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post('/keluar')->assertRedirect(route('masuk'));

    $this->assertGuest();
    expect(AuditLog::query()->where('aksi', 'logout')->exists())->toBeTrue();
});
