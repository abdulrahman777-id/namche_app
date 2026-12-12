<?php

use App\Enums\Peran;
use App\Enums\TipeAkun;
use App\Filament\Widgets\SambutanAdmin;
use App\Livewire\Beranda;
use App\Models\User;
use App\Support\MenuAplikasi;
use Database\Seeders\PeranDanIzinSeeder;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(PeranDanIzinSeeder::class);
});

it('dasbor admin menampilkan pita sambutan dengan angka ringkas sekolah', function () {
    Filament::setCurrentPanel('admin');
    $sa = User::factory()->create(['name' => 'Admin Uji', 'email' => 'sa@contoh.sch.id', 'tipe' => TipeAkun::Karyawan]);
    $sa->assignRole(Peran::SuperAdmin->value);

    $this->actingAs($sa)->get('/admin')->assertOk()->assertSee('Admin Uji');

    Livewire::actingAs($sa)->test(SambutanAdmin::class)
        ->assertSee('Siswa aktif')->assertSee('Guru')->assertSee('Kelas tahun ini')->assertSee('Izin menunggu')
        ->assertSee('Selamat');
});

it('beranda menyapa pengguna dan memberi setiap menu ikon', function () {
    $guru = User::factory()->create(['name' => 'Guru Uji', 'tipe' => TipeAkun::Guru]);
    $guru->assignRole(Peran::Guru->value);

    $menu = app(MenuAplikasi::class)->untuk($guru);
    expect($menu)->not->toBeEmpty();
    foreach ($menu as $item) {
        expect($item['ikon'])->toBeString()->not->toBeEmpty();
    }

    Livewire::actingAs($guru)->test(Beranda::class)
        ->assertSee('Guru Uji')->assertSee('Selamat')->assertSee('Pengumuman')->assertSee('Ganti password')
        ->assertSeeHtml('<svg')->assertSeeHtml('chip-ikon');
});

it('navigasi bawah memuat beranda, dua menu utama, dan pengumuman', function () {
    $guru = User::factory()->create(['tipe' => TipeAkun::Guru]);
    $guru->assignRole(Peran::Guru->value);

    $nav = app(MenuAplikasi::class)->navigasiBawah($guru);
    expect($nav[0]['label'])->toBe('Beranda')
        ->and(end($nav)['label'])->toBe('Pengumuman')
        ->and(count($nav))->toBeLessThanOrEqual(4);

    $this->actingAs($guru)->get(route('beranda'))->assertOk()
        ->assertSee('Navigasi utama')->assertSeeHtml('aria-current="page"');
});

it('halaman masuk aplikasi dan panel admin memakai tema sekolah', function () {
    $this->get(route('masuk'))->assertOk()->assertSee('latar-utama', false);
    $this->get('/admin/login')->assertOk()->assertSee('fi-simple-layout', false);
});

it('avatar admin dibuat lokal tanpa mengirim nama ke layanan luar', function () {
    Filament::setCurrentPanel('admin');
    $sa = User::factory()->create(['name' => 'Admin Uji', 'tipe' => TipeAkun::Karyawan]);
    $sa->assignRole(Peran::SuperAdmin->value);

    $url = Filament::getUserAvatarUrl($sa);
    expect($url)->toStartWith('data:image/svg+xml;base64,')
        ->and(base64_decode(substr($url, strlen('data:image/svg+xml;base64,'))))->toContain('>AU<');

    $this->actingAs($sa)->get('/admin')->assertOk()->assertDontSee('ui-avatars.com');
});
