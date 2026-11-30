<?php

use App\Enums\Hari;
use App\Enums\Peran;
use App\Filament\Resources\JadwalPikets\Pages\ManageJadwalPikets;
use App\Filament\Resources\PiketPenggantis\Pages\ManagePiketPenggantis;
use App\Models\JadwalPiket;
use App\Models\PiketPengganti;
use App\Models\User;
use App\Services\Jadwal\GuruPiketService;
use Database\Seeders\PeranDanIzinSeeder;
use Filament\Facades\Filament;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

require_once __DIR__.'/DasarJadwal.php';

beforeEach(function () {
    $this->d = siapkanJadwal();
    $this->piket = app(GuruPiketService::class);
    $this->senin = '2026-12-07'; // hari Senin
    $this->selasa = '2026-12-08';
});

it('tanggal contoh jatuh pada hari yang benar', function () {
    expect(Carbon::parse($this->senin)->dayOfWeekIso)->toBe(Hari::Senin->value)
        ->and(Carbon::parse($this->selasa)->dayOfWeekIso)->toBe(Hari::Selasa->value);
});

it('guru piket mengikuti jadwal tetap per hari', function () {
    JadwalPiket::query()->create(['guru_id' => $this->d['budi']->id, 'hari' => Hari::Senin->value]);
    JadwalPiket::query()->create(['guru_id' => $this->d['siti']->id, 'hari' => Hari::Senin->value]);
    JadwalPiket::query()->create(['guru_id' => $this->d['dewi']->id, 'hari' => Hari::Selasa->value]);

    expect($this->piket->guruPada($this->senin)->pluck('nama')->all())->toBe(['Budi Santoso', 'Siti Aminah'])
        ->and($this->piket->guruPada($this->selasa)->pluck('nama')->all())->toBe(['Dewi Lestari'])
        ->and($this->piket->sumber($this->senin))->toBe(GuruPiketService::TETAP);
});

it('penggantian per tanggal menimpa jadwal tetap pada tanggal itu saja', function () {
    JadwalPiket::query()->create(['guru_id' => $this->d['budi']->id, 'hari' => Hari::Senin->value]);
    PiketPengganti::query()->create(['guru_id' => $this->d['dewi']->id, 'tanggal' => $this->senin]);

    expect($this->piket->guruPada($this->senin)->pluck('nama')->all())->toBe(['Dewi Lestari'])
        ->and($this->piket->sumber($this->senin))->toBe(GuruPiketService::PENGGANTI);

    // Senin berikutnya kembali ke jadwal tetap.
    expect($this->piket->guruPada('2026-12-14')->pluck('nama')->all())->toBe(['Budi Santoso'])
        ->and($this->piket->sumber('2026-12-14'))->toBe(GuruPiketService::TETAP);
});

it('hari tanpa piket menghasilkan daftar kosong', function () {
    expect($this->piket->guruPada($this->senin))->toHaveCount(0)
        ->and($this->piket->sumber($this->senin))->toBe(GuruPiketService::KOSONG);
});

it('memeriksa apakah seorang guru bertugas piket pada tanggal tertentu', function () {
    JadwalPiket::query()->create(['guru_id' => $this->d['budi']->id, 'hari' => Hari::Senin->value]);

    expect($this->piket->apakahPiket($this->d['budi'], $this->senin))->toBeTrue()
        ->and($this->piket->apakahPiket($this->d['budi'], $this->selasa))->toBeFalse()
        ->and($this->piket->apakahPiket($this->d['siti'], $this->senin))->toBeFalse();
});

it('menerima objek tanggal Carbon', function () {
    JadwalPiket::query()->create(['guru_id' => $this->d['budi']->id, 'hari' => Hari::Senin->value]);

    expect($this->piket->apakahPiket($this->d['budi'], Carbon::parse($this->senin)->setTime(14, 30)))->toBeTrue();
});

it('basis data menolak guru piket ganda pada hari atau tanggal yang sama', function () {
    JadwalPiket::query()->create(['guru_id' => $this->d['budi']->id, 'hari' => Hari::Senin->value]);
    PiketPengganti::query()->create(['guru_id' => $this->d['budi']->id, 'tanggal' => $this->senin]);

    expect(fn () => JadwalPiket::query()->create(['guru_id' => $this->d['budi']->id, 'hari' => Hari::Senin->value]))->toThrow(QueryException::class);
});

describe('panel admin', function () {
    beforeEach(function () {
        $this->seed(PeranDanIzinSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole(Peran::AdminTu->value);
        $this->actingAs($admin);
        Filament::setCurrentPanel('admin');
    });

    it('menambah jadwal piket tetap dan menolak duplikat', function () {
        Livewire::test(ManageJadwalPikets::class)
            ->callAction('create', ['hari' => Hari::Senin->value, 'guru_id' => $this->d['budi']->id])
            ->assertHasNoFormErrors();

        Livewire::test(ManageJadwalPikets::class)
            ->callAction('create', ['hari' => Hari::Senin->value, 'guru_id' => $this->d['budi']->id])
            ->assertHasFormErrors(['guru_id']);

        expect(JadwalPiket::query()->count())->toBe(1);
    });

    it('menambah piket pengganti per tanggal', function () {
        Livewire::test(ManagePiketPenggantis::class)
            ->callAction('create', ['tanggal' => $this->senin, 'guru_id' => $this->d['dewi']->id])
            ->assertHasNoFormErrors();

        expect($this->piket->guruPada($this->senin)->pluck('nama')->all())->toBe(['Dewi Lestari']);
    });
});
