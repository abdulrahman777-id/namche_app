<?php

use App\Enums\Peran;
use App\Enums\TipeAkun;
use App\Filament\Widgets\SambutanAdmin;
use App\Livewire\Beranda;
use App\Models\User;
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

it('beranda menyapa pengguna dan menyusun menu sebagai ubin berwarna tanpa ikon', function () {
    $guru = User::factory()->create(['name' => 'Guru Uji', 'tipe' => TipeAkun::Guru]);
    $guru->assignRole(Peran::Guru->value);

    Livewire::actingAs($guru)->test(Beranda::class)
        ->assertSee('Guru Uji')->assertSee('Selamat')->assertSee('Pengumuman')->assertSee('Ganti password')
        ->assertSeeHtml('class="ubin')->assertDontSeeHtml('<svg');
});

it('halaman masuk aplikasi dan panel admin memakai tema sekolah', function () {
    $this->get(route('masuk'))->assertOk()->assertSee('kawung', false);
    $this->get('/admin/login')->assertOk()->assertSee('fi-simple-layout', false);
});
