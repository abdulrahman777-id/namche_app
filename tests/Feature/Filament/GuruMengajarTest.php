<?php

use App\Enums\Peran;
use App\Enums\TipeAkun;
use App\Filament\Resources\GuruMapels\Pages\ManageGuruMapels;
use App\Filament\Resources\GuruMengajars\GuruMengajarResource;
use App\Filament\Resources\GuruMengajars\Pages\ManageGuruMengajars;
use App\Models\Guru;
use App\Models\GuruMengajar;
use App\Models\Kelas;
use App\Models\MataPelajaran;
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
    $this->kLama = Kelas::query()->create(['tahun_ajaran_id' => $this->lama->id, 'tingkat' => 10, 'nama' => 'X A-1']);
    $this->budi = Guru::query()->create(['nama' => 'Budi Santoso', 'nik' => '1']);
    $this->siti = Guru::query()->create(['nama' => 'Siti Aminah', 'nik' => '2']);
    $this->mtk = MataPelajaran::query()->create(['nama' => 'Matematika']);
    $this->fisika = MataPelajaran::query()->create(['nama' => 'Fisika']);
    $this->seni = MataPelajaran::query()->create(['nama' => 'Seni Budaya']);
});

it('seorang guru dapat diberi lebih dari satu mata pelajaran', function () {
    Livewire::test(ManageGuruMapels::class)
        ->assertCanSeeTableRecords([$this->budi, $this->siti])
        ->callAction(TestAction::make('edit')->table($this->budi), ['mataPelajaran' => [$this->mtk->id, $this->fisika->id]])
        ->assertHasNoActionErrors();

    expect($this->budi->mataPelajaran()->pluck('nama')->sort()->values()->all())->toBe(['Fisika', 'Matematika'])
        ->and($this->siti->mataPelajaran()->count())->toBe(0)
        ->and($this->mtk->guru()->pluck('guru.id')->all())->toBe([$this->budi->id]);
});

it('tab Guru mapel dapat disaring dan tidak bisa membuat atau menghapus guru', function () {
    $this->budi->mataPelajaran()->attach($this->mtk);

    Livewire::test(ManageGuruMapels::class)
        ->assertActionDoesNotExist('create')
        ->filterTable('mapel', $this->mtk->id)
        ->assertCanSeeTableRecords([$this->budi])->assertCanNotSeeTableRecords([$this->siti])
        ->removeTableFilter('mapel')
        ->filterTable('belum', 'belum')
        ->assertCanSeeTableRecords([$this->siti])->assertCanNotSeeTableRecords([$this->budi]);
});

it('guru mengajar menugaskan seorang guru ke beberapa kelas sekaligus tanpa data ganda', function () {
    $this->budi->mataPelajaran()->attach($this->mtk);

    Livewire::test(ManageGuruMengajars::class)
        ->callAction('create', ['guru_id' => $this->budi->id, 'mata_pelajaran_id' => $this->mtk->id, 'kelas_ids' => [$this->k1->id, $this->k2->id]])
        ->assertHasNoActionErrors();
    expect(GuruMengajar::query()->count())->toBe(2);

    // Mengulang penugasan yang sama tidak membuat data ganda.
    Livewire::test(ManageGuruMengajars::class)
        ->callAction('create', ['guru_id' => $this->budi->id, 'mata_pelajaran_id' => $this->mtk->id, 'kelas_ids' => [$this->k1->id]])
        ->assertHasNoActionErrors();
    expect(GuruMengajar::query()->count())->toBe(2);
});

it('opsi kelas pada formulir tambah: semua kelas tahun ajaran aktif, yang sudah ditugaskan ditandai', function () {
    GuruMengajar::query()->create(['guru_id' => $this->budi->id, 'kelas_id' => $this->k1->id, 'mata_pelajaran_id' => $this->mtk->id]);

    $metode = new ReflectionMethod(GuruMengajarResource::class, 'opsiKelasUntukTambah');
    $opsi = $metode->invoke(null, $this->budi->id, $this->mtk->id);
    $tanpaPilihan = $metode->invoke(null, null, null);

    expect($opsi[$this->k1->id])->toBe('X E-1 (sudah)')->and($opsi[$this->k2->id])->toBe('X E-2')
        ->and(array_key_exists($this->kLama->id, $opsi))->toBeFalse()
        ->and($tanpaPilihan[$this->k1->id])->toBe('X E-1');
});

it('formulir tambah memakai kotak centang (CheckboxList) dan formulir ubah memakai pilihan tunggal', function () {
    $komponen = fn (string $operasi) => collect(GuruMengajarResource::form(Schema::make(Livewire::new(ManageGuruMengajars::class)))->operation($operasi)->getFlatComponents())
        ->filter(fn ($k) => $k instanceof Field && in_array($k->getName(), ['kelas_id', 'kelas_ids'], true) && $k->isVisible())->first();

    // Nama state harus berbeda: bila sama, kotak centang terikat ke satu nilai bukan larik sehingga satu klik mencentang semua.
    expect($komponen('create'))->toBeInstanceOf(CheckboxList::class)->and($komponen('create')->getName())->toBe('kelas_ids')
        ->and($komponen('edit'))->toBeInstanceOf(Select::class)->and($komponen('edit')->getName())->toBe('kelas_id');
});

it('guru mengajar hanya menerima mata pelajaran yang sudah ditetapkan untuk guru itu', function () {
    $this->budi->mataPelajaran()->attach($this->mtk);

    Livewire::test(ManageGuruMengajars::class)
        ->callAction('create', ['guru_id' => $this->budi->id, 'mata_pelajaran_id' => $this->seni->id, 'kelas_ids' => [$this->k1->id]])
        ->assertHasActionErrors(['mata_pelajaran_id']);

    expect(GuruMengajar::query()->count())->toBe(0);
});

it('guru mengajar menampilkan tahun ajaran aktif secara bawaan dan dapat disaring per guru', function () {
    $this->budi->mataPelajaran()->attach($this->mtk);
    $this->siti->mataPelajaran()->attach($this->fisika);
    $a = GuruMengajar::query()->create(['guru_id' => $this->budi->id, 'kelas_id' => $this->k1->id, 'mata_pelajaran_id' => $this->mtk->id]);
    $b = GuruMengajar::query()->create(['guru_id' => $this->siti->id, 'kelas_id' => $this->k2->id, 'mata_pelajaran_id' => $this->fisika->id]);
    $lama = GuruMengajar::query()->create(['guru_id' => $this->budi->id, 'kelas_id' => $this->kLama->id, 'mata_pelajaran_id' => $this->mtk->id]);

    Livewire::test(ManageGuruMengajars::class)
        ->assertCanSeeTableRecords([$a, $b])->assertCanNotSeeTableRecords([$lama])
        ->filterTable('guru_id', $this->budi->id)
        ->assertCanSeeTableRecords([$a])->assertCanNotSeeTableRecords([$b]);
});

it('guru mengajar dapat diubah dan dihapus', function () {
    $this->budi->mataPelajaran()->attach([$this->mtk->id, $this->fisika->id]);
    $a = GuruMengajar::query()->create(['guru_id' => $this->budi->id, 'kelas_id' => $this->k1->id, 'mata_pelajaran_id' => $this->mtk->id]);

    Livewire::test(ManageGuruMengajars::class)
        ->callAction(TestAction::make('edit')->table($a), ['guru_id' => $this->budi->id, 'mata_pelajaran_id' => $this->fisika->id, 'kelas_id' => $this->k2->id])
        ->assertHasNoActionErrors();
    expect($a->refresh()->kelas_id)->toBe($this->k2->id)->and($a->mata_pelajaran_id)->toBe($this->fisika->id);

    Livewire::test(ManageGuruMengajars::class)->callAction(TestAction::make('delete')->table($a));
    expect(GuruMengajar::query()->count())->toBe(0);
});

it('mata pelajaran tidak dapat dilepas dari guru selama masih dipakai penugasan kelas', function () {
    $this->budi->mataPelajaran()->attach([$this->mtk->id, $this->fisika->id]);
    GuruMengajar::query()->create(['guru_id' => $this->budi->id, 'kelas_id' => $this->k1->id, 'mata_pelajaran_id' => $this->mtk->id]);

    Livewire::test(ManageGuruMapels::class)
        ->callAction(TestAction::make('edit')->table($this->budi), ['mataPelajaran' => [$this->fisika->id]])
        ->assertHasActionErrors(['mataPelajaran']);
    expect($this->budi->mataPelajaran()->count())->toBe(2);

    // Menambah mapel baru tetap boleh.
    Livewire::test(ManageGuruMapels::class)
        ->callAction(TestAction::make('edit')->table($this->budi), ['mataPelajaran' => [$this->mtk->id, $this->fisika->id, $this->seni->id]])
        ->assertHasNoActionErrors();
    expect($this->budi->mataPelajaran()->count())->toBe(3);
});

it('menghapus guru atau mata pelajaran membersihkan penugasannya', function () {
    $this->budi->mataPelajaran()->attach($this->mtk);
    GuruMengajar::query()->create(['guru_id' => $this->budi->id, 'kelas_id' => $this->k1->id, 'mata_pelajaran_id' => $this->mtk->id]);

    $this->mtk->delete();

    expect(GuruMengajar::query()->count())->toBe(0)
        ->and($this->budi->mataPelajaran()->count())->toBe(0);
});
