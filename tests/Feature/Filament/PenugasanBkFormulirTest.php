<?php

use App\Enums\Peran;
use App\Enums\TipeAkun;
use App\Filament\Resources\PenugasanBks\Pages\ManagePenugasanBks;
use App\Filament\Resources\PenugasanBks\PenugasanBkResource;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\PenugasanBk;
use App\Models\TahunAjaran;
use App\Models\User;
use Database\Seeders\PeranDanIzinSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(PeranDanIzinSeeder::class);
    Filament::setCurrentPanel('admin');
    $tu = User::factory()->create(['tipe' => TipeAkun::Karyawan]);
    $tu->assignRole(Peran::AdminTu->value);
    $this->actingAs($tu);

    $this->ta = TahunAjaran::query()->create(['nama' => '2026/2027', 'tanggal_mulai' => '2026-07-13', 'tanggal_selesai' => '2027-06-26', 'aktif' => true]);
    $this->lama = TahunAjaran::query()->create(['nama' => '2025/2026', 'tanggal_mulai' => '2025-07-14', 'tanggal_selesai' => '2026-06-27', 'aktif' => false]);
    $this->k1 = Kelas::query()->create(['tahun_ajaran_id' => $this->ta->id, 'tingkat' => 10, 'nama' => 'X E-1']);
    $this->k2 = Kelas::query()->create(['tahun_ajaran_id' => $this->ta->id, 'tingkat' => 10, 'nama' => 'X E-2']);
    $this->k3 = Kelas::query()->create(['tahun_ajaran_id' => $this->ta->id, 'tingkat' => 11, 'nama' => 'XI E-1']);
    $this->kLama = Kelas::query()->create(['tahun_ajaran_id' => $this->lama->id, 'tingkat' => 10, 'nama' => 'X A-1']);
    $this->guru = Guru::query()->create(['nama' => 'Bu BK', 'nik' => '11']);
    $this->akunBk = User::factory()->create(['tipe' => TipeAkun::Guru]);
    $this->guru->update(['user_id' => $this->akunBk->id]);
});

it('guru BK dapat ditugaskan ke beberapa kelas sekaligus, role BK tersinkron, tanpa data ganda', function () {
    Livewire::test(ManagePenugasanBks::class)
        ->callAction('create', ['tahun_ajaran_id' => $this->ta->id, 'guru_id' => $this->guru->id, 'kelas_ids' => [$this->k1->id, $this->k2->id, $this->k3->id]])
        ->assertHasNoActionErrors();

    expect(PenugasanBk::query()->count())->toBe(3)->and($this->akunBk->refresh()->hasRole(Peran::GuruBk->value))->toBeTrue();

    Livewire::test(ManagePenugasanBks::class)
        ->callAction('create', ['tahun_ajaran_id' => $this->ta->id, 'guru_id' => $this->guru->id, 'kelas_ids' => [$this->k1->id]])
        ->assertHasNoActionErrors();

    expect(PenugasanBk::query()->count())->toBe(3);
});

it('kelas wajib dicentang minimal satu', function () {
    Livewire::test(ManagePenugasanBks::class)
        ->callAction('create', ['tahun_ajaran_id' => $this->ta->id, 'guru_id' => $this->guru->id, 'kelas_ids' => []])
        ->assertHasActionErrors(['kelas_ids' => 'required']);
});

it('opsi kelas mengikuti tahun ajaran terpilih dan menandai yang sudah dipegang guru', function () {
    PenugasanBk::query()->create(['guru_id' => $this->guru->id, 'kelas_id' => $this->k1->id, 'tahun_ajaran_id' => $this->ta->id]);

    $opsi = PenugasanBkResource::opsiKelas($this->ta->id, $this->guru->id);

    expect(array_values($opsi))->toBe(['X E-1 (sudah)', 'X E-2', 'XI E-1'])
        ->and(array_values(PenugasanBkResource::opsiKelas($this->lama->id, $this->guru->id)))->toBe(['X A-1'])
        ->and(PenugasanBkResource::opsiKelas(null, null)[$this->k1->id])->toBe('X E-1');
});

it('mengubah penugasan tetap memakai satu kelas', function () {
    $p = PenugasanBk::query()->create(['guru_id' => $this->guru->id, 'kelas_id' => $this->k1->id, 'tahun_ajaran_id' => $this->ta->id]);

    Livewire::test(ManagePenugasanBks::class)
        ->callAction(TestAction::make('edit')->table($p), ['tahun_ajaran_id' => $this->ta->id, 'guru_id' => $this->guru->id, 'kelas_id' => $this->k2->id])
        ->assertHasNoActionErrors();

    expect($p->refresh()->kelas_id)->toBe($this->k2->id);
});

it('formulir tambah memakai kotak centang bernama state sendiri, formulir ubah memakai pilihan tunggal', function () {
    $komponen = fn (string $operasi) => collect(PenugasanBkResource::form(Schema::make(Livewire::new(ManagePenugasanBks::class)))->operation($operasi)->getFlatComponents())
        ->filter(fn ($k) => $k instanceof Field && in_array($k->getName(), ['kelas_id', 'kelas_ids'], true) && $k->isVisible())->first();

    // Nama state harus berbeda: bila sama, kotak centang terikat ke satu nilai bukan larik sehingga satu klik mencentang semua.
    expect($komponen('create'))->toBeInstanceOf(CheckboxList::class)->and($komponen('create')->getName())->toBe('kelas_ids')
        ->and($komponen('edit'))->toBeInstanceOf(Select::class)->and($komponen('edit')->getName())->toBe('kelas_id');
});
