<?php

use App\Enums\Peran;
use App\Enums\TipeAkun;
use App\Filament\Clusters\Pengguna\PenggunaCluster;
use App\Filament\Clusters\Penugasan\PenugasanCluster;
use App\Filament\Clusters\PeriodeAkademik\PeriodeAkademikCluster;
use App\Filament\Resources\GuruMapels\GuruMapelResource;
use App\Filament\Resources\GuruMengajars\GuruMengajarResource;
use App\Filament\Resources\Gurus\GuruResource;
use App\Filament\Resources\Karyawans\KaryawanResource;
use App\Filament\Resources\MataPelajarans\MataPelajaranResource;
use App\Filament\Resources\PenugasanBks\PenugasanBkResource;
use App\Filament\Resources\PenugasanWakas\PenugasanWakaResource;
use App\Filament\Resources\Semesters\SemesterResource;
use App\Filament\Resources\Siswas\SiswaResource;
use App\Filament\Resources\TahunAjarans\TahunAjaranResource;
use App\Filament\Resources\WaliKelas\WaliKelasResource;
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

it('menu Penugasan memuat lima tab: guru mapel, guru mengajar, wali kelas, guru BK, dan wakil kepala sekolah', function () {
    $resources = [GuruMapelResource::class, GuruMengajarResource::class, WaliKelasResource::class, PenugasanBkResource::class, PenugasanWakaResource::class];
    foreach ($resources as $resource) {
        expect($resource::getCluster())->toBe(PenugasanCluster::class)
            ->and($resource::getNavigationGroup())->toBeNull();
    }
    expect(PenugasanCluster::getNavigationGroup())->toBe('Data Induk');

    $this->actingAs($this->admin);
    $label = collect(Filament::getNavigation())
        ->flatMap(fn ($grup) => $grup->getItems())
        ->map(fn ($item) => $item->getLabel());
    expect($label)->toContain('Penugasan')
        ->not->toContain('Wali kelas')->not->toContain('Guru BK per kelas')->not->toContain('Wakil kepala sekolah')
        ->not->toContain('Guru mapel')->not->toContain('Guru mengajar');

    $this->get(WaliKelasResource::getUrl())->assertOk()
        ->assertSeeInOrder(['Guru mapel', 'Guru mengajar', 'Wali kelas', 'Guru BK per kelas', 'Wakil kepala sekolah']);
    foreach ($resources as $resource) {
        $this->get($resource::getUrl())->assertOk();
    }
    $this->get(PenugasanCluster::getUrl())->assertRedirect(GuruMapelResource::getUrl());
});

it('mata pelajaran berada di grup Data Induk, bukan Jadwal', function () {
    expect(MataPelajaranResource::getNavigationGroup())->toBe('Data Induk');

    $this->actingAs($this->admin);
    $nav = collect(Filament::getNavigation())->mapWithKeys(
        fn ($grup) => [(string) $grup->getLabel() => collect($grup->getItems())->map(fn ($i) => $i->getLabel())->all()]
    )->all();
    expect($nav['Data Induk'])->toContain('Mata pelajaran')
        ->and($nav['Jadwal'])->not->toContain('Mata pelajaran');
    $this->get(MataPelajaranResource::getUrl())->assertOk();
});
