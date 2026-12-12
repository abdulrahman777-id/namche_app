<?php

use App\Actions\Akun\BuatUlangPasswordAwal;
use App\Enums\Peran;
use App\Enums\TipeAkun;
use App\Filament\Pages\PasswordAwalHalaman;
use App\Jobs\BuatUlangPasswordAwalJob;
use App\Models\AuditLog;
use App\Models\PasswordAwal;
use App\Models\User;
use Database\Seeders\PeranDanIzinSeeder;
use Filament\Facades\Filament;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

require_once __DIR__.'/Izin/DasarIzin.php';

beforeEach(function () {
    $this->seed(PeranDanIzinSeeder::class);
    $this->d = siapkanIzin();
    // siapkanIzin membuat akun tanpa pernah masuk; password awal lama sudah "dibuka" (tidak ada di tabel).
    // Seperti akun hasil impor: belum pernah masuk dan wajib ganti password.
    User::query()->update(['must_change_password' => true, 'terakhir_login' => null]);
    User::query()->whereIn('id', [$this->d['userAni']->id, $this->d['userBudiSiswa']->id])->update(['tipe' => TipeAkun::Siswa->value]);
    User::query()->whereIn('id', [$this->d['userOrtuAni']->id, $this->d['userOrtuBudi']->id])->update(['tipe' => TipeAkun::OrangTua->value]);
    $this->aksi = app(BuatUlangPasswordAwal::class);
});

it('kandidat: hanya akun yang belum pernah masuk, bukan akun panel, tanpa daftar cetak tertunda', function () {
    $sudahMasuk = akun(Peran::Guru, $this->d['budi']);
    $sudahMasuk->update(['terakhir_login' => now(), 'must_change_password' => true]);
    $kepsek = akun(Peran::KepalaSekolah);
    $admin = akun(Peran::AdminTu);
    $tunggu = akun(Peran::Guru, $this->d['dewi']);
    User::query()->whereIn('id', [$kepsek->id, $admin->id, $tunggu->id])->update(['must_change_password' => true]);
    PasswordAwal::query()->create(['user_id' => $tunggu->id, 'password' => 'x', 'kelompok' => 'Guru']);

    $id = $this->aksi->kandidat()->pluck('user.id')->all();

    expect($id)->toContain($this->d['userOrtuAni']->id)->toContain($this->d['userAni']->id)
        ->not->toContain($sudahMasuk->id)->not->toContain($kepsek->id)->not->toContain($admin->id)->not->toContain($tunggu->id);
});

it('kelompok: guru = Guru, siswa dan orang tua = nama kelas, staf = Staf', function () {
    $staf = User::factory()->create(['tipe' => TipeAkun::Karyawan, 'must_change_password' => true]);

    $kelompok = $this->aksi->kandidat()->mapWithKeys(fn ($k) => [$k['user']->id => $k['kelompok']]);

    expect($kelompok[$this->d['userAni']->id])->toBe('X E-1')->and($kelompok[$this->d['userOrtuAni']->id])->toBe('X E-1')
        ->and($kelompok[$staf->id])->toBe('Staf');
});

it('membuat ulang password: password lama tidak berlaku, yang baru masuk daftar cetak, tercatat di audit', function () {
    $user = $this->d['userOrtuAni'];
    $lama = $user->password;

    $jumlah = $this->aksi->jalankan('X E-1', pelakuId: akun(Peran::SuperAdmin)->id);

    $baris = PasswordAwal::query()->where('user_id', $user->id)->first();
    expect($jumlah)->toBeGreaterThanOrEqual(2)->and($baris->kelompok)->toBe('X E-1')
        ->and(Hash::check($baris->password, $user->refresh()->password))->toBeTrue()
        ->and($user->password)->not->toBe($lama)->and($user->must_change_password)->toBeTrue()
        ->and(AuditLog::query()->where('aksi', 'password_awal.buat_ulang')->exists())->toBeTrue();
});

it('hanya kelompok yang dipilih; panggilan kedua tidak membuat ulang yang sudah menunggu cetak', function () {
    $guru = $this->d['userBudi'];
    $this->aksi->jalankan('X E-1');

    expect(PasswordAwal::query()->where('user_id', $guru->id)->exists())->toBeFalse();

    $ulang = $this->aksi->jalankan('X E-1');
    expect($ulang)->toBe(0);
});

it('login dari pintu mana pun mencatat waktu masuk sehingga tidak lagi menjadi kandidat', function () {
    $user = $this->d['userBudi'];
    expect($this->aksi->kandidat()->pluck('user.id')->all())->toContain($user->id);

    event(new Login('web', $user, false));

    expect($user->refresh()->terakhir_login)->not->toBeNull()
        ->and($this->aksi->kandidat()->pluck('user.id')->all())->not->toContain($user->id);
});

it('tombol di halaman Password awal mengantrekan pembuatan ulang', function () {
    Queue::fake();
    $sa = akun(Peran::SuperAdmin);
    Filament::setCurrentPanel('admin');

    Livewire::actingAs($sa)->test(PasswordAwalHalaman::class)
        ->assertSee('Akun yang belum pernah masuk')->assertSee('Buat ulang password awal')
        ->callAction('buat_ulang', ['kelompok' => '__semua']);

    Queue::assertPushed(BuatUlangPasswordAwalJob::class, fn ($j) => $j->kelompok === null && $j->pelakuId === $sa->id);
});

it('job membuat ulang password untuk kelompok yang dipilih', function () {
    (new BuatUlangPasswordAwalJob('Guru'))->handle($this->aksi);

    expect(PasswordAwal::query()->where('user_id', $this->d['userBudi']->id)->where('kelompok', 'Guru')->exists())->toBeTrue();
});
