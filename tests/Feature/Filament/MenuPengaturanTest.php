<?php

use App\Enums\Peran;
use App\Enums\TipeAkun;
use App\Filament\Clusters\Akun\AkunCluster;
use App\Filament\Clusters\Whatsapp\WhatsappCluster;
use App\Filament\Pages\PasswordAwalHalaman;
use App\Filament\Pages\PengaturanFonnte;
use App\Filament\Resources\Akuns\AkunResource;
use App\Filament\Resources\NotifikasiWas\NotifikasiWaResource;
use App\Filament\Resources\Sekolahs\SekolahResource;
use App\Filament\Resources\TemplatWas\TemplatWaResource;
use App\Models\PasswordAwal;
use App\Models\User;
use Database\Seeders\PeranDanIzinSeeder;
use Filament\Facades\Filament;

beforeEach(function () {
    $this->seed(PeranDanIzinSeeder::class);
    Filament::setCurrentPanel('admin');
    $this->sa = User::factory()->create(['tipe' => TipeAkun::Karyawan]);
    $this->sa->assignRole(Peran::SuperAdmin->value);
    $this->tu = User::factory()->create(['tipe' => TipeAkun::Karyawan]);
    $this->tu->assignRole(Peran::AdminTu->value);
});

function itemSidebar(User $user): array
{
    test()->actingAs($user);

    return collect(Filament::getNavigation())->mapWithKeys(
        fn ($grup) => [(string) $grup->getLabel() => collect($grup->getItems())->map(fn ($i) => $i->getLabel())->all()]
    )->all();
}

it('grup Pengaturan memuat Data sekolah, Akun, dan WhatsApp sebagai menu, ditambah Modul', function () {
    $nav = itemSidebar($this->sa);

    expect($nav['Pengaturan'])->toBe(['Data sekolah', 'Akun', 'WhatsApp', 'Modul'])
        ->and($nav)->not->toHaveKey('WhatsApp')->not->toHaveKey('Akun')
        ->and(array_keys($nav))->toContain('Data Induk')
        ->and($nav['Data Induk'])->not->toContain('Identitas sekolah');
    expect(array_key_last($nav))->toBe('Pengaturan');
});

it('menu Akun bertab Data akun dan Password awal', function () {
    expect(AkunResource::getCluster())->toBe(AkunCluster::class)
        ->and(PasswordAwalHalaman::getCluster())->toBe(AkunCluster::class);

    $this->actingAs($this->tu)->get(AkunResource::getUrl())->assertOk()
        ->assertSeeInOrder(['Data akun', 'Password awal']);
    $this->get(AkunCluster::getUrl())->assertRedirect(AkunResource::getUrl());
});

it('tab Password awal menampilkan jumlah per kelompok tanpa membuka password', function () {
    $this->actingAs($this->tu)->get(PasswordAwalHalaman::getUrl())->assertOk()
        ->assertSee('Tidak ada password awal yang menunggu dicetak');

    $siswa = User::factory()->create();
    PasswordAwal::query()->create(['user_id' => $siswa->id, 'kelompok' => 'X E-1', 'password' => 'RAHASIA-123']);

    $this->get(PasswordAwalHalaman::getUrl())->assertOk()
        ->assertSee('X E-1')->assertSee('1 akun')->assertSee(route('password-awal.cetak'), false)
        ->assertDontSee('RAHASIA-123');
    expect(PasswordAwal::query()->count())->toBe(1);
});

it('tab Password awal hanya untuk pengelola akun', function () {
    $guru = User::factory()->create(['tipe' => TipeAkun::Guru]);
    $guru->assignRole(Peran::Guru->value);

    $this->actingAs($guru)->get(PasswordAwalHalaman::getUrl())->assertForbidden();
});

it('menu WhatsApp bertab Pengaturan Fonnte, Templat pesan, dan Log pengiriman untuk Super Admin saja', function () {
    expect(PengaturanFonnte::getCluster())->toBe(WhatsappCluster::class)
        ->and(TemplatWaResource::getCluster())->toBe(WhatsappCluster::class)
        ->and(NotifikasiWaResource::getCluster())->toBe(WhatsappCluster::class);

    $this->actingAs($this->sa)->get(PengaturanFonnte::getUrl())->assertOk()
        ->assertSeeInOrder(['Pengaturan Fonnte', 'Templat pesan', 'Log pengiriman']);
    $this->get(TemplatWaResource::getUrl())->assertOk();
    $this->get(NotifikasiWaResource::getUrl())->assertOk();
    $this->get(WhatsappCluster::getUrl())->assertRedirect(PengaturanFonnte::getUrl());

    $this->actingAs($this->tu)->get(WhatsappCluster::getUrl())->assertForbidden();
    expect(WhatsappCluster::shouldRegisterNavigation())->toBeFalse()
        ->and(AkunCluster::shouldRegisterNavigation())->toBeTrue();
});

it('Data sekolah berada di grup Pengaturan', function () {
    expect(SekolahResource::getNavigationGroup())->toBe('Pengaturan')
        ->and(SekolahResource::getNavigationLabel())->toBe('Data sekolah');
    $this->actingAs($this->tu)->get(SekolahResource::getUrl())->assertOk();
});
