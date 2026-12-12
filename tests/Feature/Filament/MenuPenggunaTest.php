<?php

use App\Enums\Peran;
use App\Enums\TipeAkun;
use App\Filament\Clusters\Pengguna\PenggunaCluster;
use App\Filament\Clusters\PeriodeAkademik\PeriodeAkademikCluster;
use App\Filament\Resources\Gurus\GuruResource;
use App\Filament\Resources\Karyawans\KaryawanResource;
use App\Filament\Resources\Semesters\SemesterResource;
use App\Filament\Resources\Siswas\SiswaResource;
use App\Filament\Resources\TahunAjarans\TahunAjaranResource;
use App\Models\User;
use Database\Seeders\PeranDanIzinSeeder;
use Filament\Facades\Filament;

beforeEach(function () {
    $this->seed(PeranDanIzinSeeder::class);
    Filament::setCurrentPanel('admin');
    $this->admin = User::factory()->create(['tipe' => TipeAkun::Karyawan]);
    $this->admin->assignRole(Peran::AdminTu->value);
});

it('siswa, guru, dan karyawan berada di satu menu Pengguna dengan urutan tab siswa, guru, karyawan', function () {
    foreach ([SiswaResource::class, GuruResource::class, KaryawanResource::class] as $resource) {
        expect($resource::getCluster())->toBe(PenggunaCluster::class)
            ->and($resource::getNavigationGroup())->toBeNull();
    }

    expect(PenggunaCluster::getNavigationGroup())->toBe('Data Induk')
        ->and(PenggunaCluster::getNavigationLabel())->toBe('Pengguna');

    $this->actingAs($this->admin);
    $label = collect(Filament::getNavigation())
        ->flatMap(fn ($grup) => $grup->getItems())
        ->map(fn ($item) => $item->getLabel());
    expect($label)->toContain('Pengguna')->not->toContain('Siswa')->not->toContain('Guru')->not->toContain('Karyawan');

    $this->get(SiswaResource::getUrl())->assertOk()
        ->assertSeeInOrder(['Siswa', 'Guru', 'Karyawan'])
        ->assertSee(GuruResource::getUrl(), false)
        ->assertSee(KaryawanResource::getUrl(), false);
});

it('membuka menu Pengguna langsung menuju tab siswa', function () {
    $this->actingAs($this->admin)->get(PenggunaCluster::getUrl())
        ->assertRedirect(SiswaResource::getUrl());
});

it('pengguna tanpa hak data induk tidak melihat menu Pengguna', function () {
    $guru = User::factory()->create(['tipe' => TipeAkun::Guru]);
    $guru->assignRole(Peran::Guru->value);

    expect(PenggunaCluster::canAccess())->toBeFalse();
    $this->actingAs($guru);
    expect(PenggunaCluster::canAccess())->toBeFalse()
        ->and(PenggunaCluster::shouldRegisterNavigation())->toBeFalse();
});

it('tahun ajaran dan semester berada di satu menu dengan dua tab', function () {
    foreach ([TahunAjaranResource::class, SemesterResource::class] as $resource) {
        expect($resource::getCluster())->toBe(PeriodeAkademikCluster::class)
            ->and($resource::getNavigationGroup())->toBeNull();
    }
    expect(PeriodeAkademikCluster::getNavigationGroup())->toBe('Data Induk');

    $this->actingAs($this->admin);
    $label = collect(Filament::getNavigation())
        ->flatMap(fn ($grup) => $grup->getItems())
        ->map(fn ($item) => $item->getLabel());
    expect($label)->toContain('Tahun ajaran dan semester')->not->toContain('Tahun ajaran')->not->toContain('Semester');

    $this->get(TahunAjaranResource::getUrl())->assertOk()
        ->assertSeeInOrder(['Tahun ajaran', 'Semester'])
        ->assertSee(SemesterResource::getUrl(), false);
    $this->get(SemesterResource::getUrl())->assertOk();
    $this->get(PeriodeAkademikCluster::getUrl())->assertRedirect(TahunAjaranResource::getUrl());
});
