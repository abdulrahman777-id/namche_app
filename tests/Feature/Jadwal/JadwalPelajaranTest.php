<?php

use App\Actions\Jadwal\SimpanJadwalPelajaran;
use App\Enums\Hari;
use App\Enums\Peran;
use App\Exceptions\BentrokJadwal;
use App\Filament\Resources\JadwalPelajarans\JadwalPelajaranResource;
use App\Filament\Resources\JadwalPelajarans\Pages\ManageJadwalPelajarans;
use App\Filament\Resources\JadwalPikets\JadwalPiketResource;
use App\Filament\Resources\JamPelajarans\JamPelajaranResource;
use App\Filament\Resources\JamPelajarans\Pages\ManageJamPelajarans;
use App\Filament\Resources\MataPelajarans\MataPelajaranResource;
use App\Filament\Resources\PiketPenggantis\PiketPenggantiResource;
use App\Models\AuditLog;
use App\Models\JadwalPelajaran;
use App\Models\JamPelajaran;
use App\Models\User;
use App\Services\Jadwal\CekBentrokJadwal;
use App\Services\Jadwal\CekTumpangTindihJam;
use Database\Seeders\PeranDanIzinSeeder;
use Filament\Facades\Filament;
use Illuminate\Database\QueryException;
use Livewire\Livewire;

require_once __DIR__.'/DasarJadwal.php';

beforeEach(function () {
    $this->seed(PeranDanIzinSeeder::class);
    $this->d = siapkanJadwal();
});

function dataJadwal(array $d, array $ubah = []): array
{
    return array_merge([
        'kelas_id' => $d['k1']->id, 'mata_pelajaran_id' => $d['mtk']->id, 'guru_id' => $d['budi']->id,
        'hari' => Hari::Senin->value, 'jam_pelajaran_id' => $d['jam'][1]->id,
    ], $ubah);
}

it('menyimpan jadwal dan mencatat audit', function () {
    $jadwal = app(SimpanJadwalPelajaran::class)->jalankan(dataJadwal($this->d));

    expect($jadwal->exists)->toBeTrue()
        ->and($jadwal->namaHari())->toBe('Senin')
        ->and(AuditLog::query()->where('aksi', 'jadwal.buat')->exists())->toBeTrue();
});

it('menolak guru yang mengajar dua kelas pada jam yang sama', function () {
    app(SimpanJadwalPelajaran::class)->jalankan(dataJadwal($this->d));

    expect(fn () => app(SimpanJadwalPelajaran::class)->jalankan(dataJadwal($this->d, ['kelas_id' => $this->d['k2']->id])))
        ->toThrow(BentrokJadwal::class, 'Budi Santoso sudah mengajar di kelas X E-1 pada Senin jam ke-1');

    expect(JadwalPelajaran::query()->count())->toBe(1);
});

it('menolak kelas yang memiliki dua pelajaran pada jam yang sama', function () {
    app(SimpanJadwalPelajaran::class)->jalankan(dataJadwal($this->d));

    expect(fn () => app(SimpanJadwalPelajaran::class)->jalankan(dataJadwal($this->d, ['guru_id' => $this->d['siti']->id, 'mata_pelajaran_id' => $this->d['bio']->id])))
        ->toThrow(BentrokJadwal::class, 'Kelas X E-1 sudah punya pelajaran Matematika');
});

it('mengizinkan guru yang sama pada hari atau jam yang berbeda', function () {
    $aksi = app(SimpanJadwalPelajaran::class);
    $aksi->jalankan(dataJadwal($this->d));
    $aksi->jalankan(dataJadwal($this->d, ['kelas_id' => $this->d['k2']->id, 'jam_pelajaran_id' => $this->d['jam'][2]->id]));
    $aksi->jalankan(dataJadwal($this->d, ['kelas_id' => $this->d['k2']->id, 'hari' => Hari::Selasa->value]));

    expect(JadwalPelajaran::query()->count())->toBe(3);
});

it('mengubah jadwal sendiri tidak dianggap bentrok dengan dirinya', function () {
    $jadwal = app(SimpanJadwalPelajaran::class)->jalankan(dataJadwal($this->d));

    app(SimpanJadwalPelajaran::class)->jalankan(dataJadwal($this->d, ['mata_pelajaran_id' => $this->d['bio']->id]), $jadwal);

    expect($jadwal->refresh()->mata_pelajaran_id)->toBe($this->d['bio']->id)
        ->and(AuditLog::query()->where('aksi', 'jadwal.ubah')->exists())->toBeTrue();
});

it('menolak jadwal pada jam istirahat', function () {
    expect(fn () => app(SimpanJadwalPelajaran::class)->jalankan(dataJadwal($this->d, ['jam_pelajaran_id' => $this->d['jam'][4]->id])))
        ->toThrow(BentrokJadwal::class, 'waktu istirahat');
});

it('menjaga bentrok di tingkat basis data juga', function () {
    JadwalPelajaran::query()->create(dataJadwal($this->d));

    expect(fn () => JadwalPelajaran::query()->create(dataJadwal($this->d, ['kelas_id' => $this->d['k2']->id])))
        ->toThrow(QueryException::class);
});

it('mata pelajaran dan jam yang dipakai jadwal tidak dapat dihapus', function () {
    JadwalPelajaran::query()->create(dataJadwal($this->d));

    expect(fn () => $this->d['mtk']->delete())->toThrow(QueryException::class);
});

it('mendeteksi tumpang tindih jam pelajaran', function () {
    $cek = app(CekTumpangTindihJam::class);

    expect($cek->cari('09:30', '10:15'))->toBe([])
        ->and($cek->cari('07:30', '08:00'))->not->toBe([])
        ->and($cek->cari('06:00', '07:00'))->toBe([]) // berimpit di titik batas, bukan tumpang tindih
        ->and($cek->cari('08:00', '07:30'))->toBe(['Jam selesai harus setelah jam mulai.'])
        ->and($cek->cari('07:00', '07:45', $this->d['jam'][1]->id))->toBe([]); // dirinya sendiri dikecualikan
});

it('urutan jam pelajaran unik', function () {
    expect(fn () => JamPelajaran::query()->create(['urutan' => 1, 'jam_mulai' => '15:00', 'jam_selesai' => '15:45']))
        ->toThrow(QueryException::class);
});

it('membaca nama hari dalam berbagai tulisan', function () {
    expect(Hari::dariTeks('Senin'))->toBe(Hari::Senin)
        ->and(Hari::dariTeks(' senin '))->toBe(Hari::Senin)
        ->and(Hari::dariTeks("Jum'at"))->toBe(Hari::Jumat)
        ->and(Hari::dariTeks('JUMAT'))->toBe(Hari::Jumat)
        ->and(Hari::dariTeks('Sab'))->toBe(Hari::Sabtu)
        ->and(Hari::dariTeks('3'))->toBe(Hari::Rabu)
        ->and(Hari::dariTeks('8'))->toBeNull()
        ->and(Hari::dariTeks('bukan hari'))->toBeNull()
        ->and(Hari::dariTeks(null))->toBeNull();
});

it('pesan bentrok menyebut semua masalah sekaligus', function () {
    JadwalPelajaran::query()->create(dataJadwal($this->d));
    JadwalPelajaran::query()->create(dataJadwal($this->d, ['kelas_id' => $this->d['k2']->id, 'guru_id' => $this->d['siti']->id, 'mata_pelajaran_id' => $this->d['bio']->id, 'jam_pelajaran_id' => $this->d['jam'][2]->id]));

    $pesan = app(CekBentrokJadwal::class)->cari($this->d['k2']->id, Hari::Senin->value, $this->d['jam'][1]->id, $this->d['budi']->id);

    expect($pesan)->toHaveCount(1)->and($pesan[0])->toContain('Budi Santoso');
});

describe('panel admin', function () {
    beforeEach(function () {
        $this->admin = User::factory()->create();
        $this->admin->assignRole(Peran::AdminTu->value);
        $this->actingAs($this->admin);
        Filament::setCurrentPanel('admin');
    });

    it('membuka semua halaman jadwal', function () {
        foreach ([MataPelajaranResource::class, JamPelajaranResource::class, JadwalPelajaranResource::class, JadwalPiketResource::class, PiketPenggantiResource::class] as $resource) {
            $this->get($resource::getUrl())->assertOk();
        }
    });

    it('menutup halaman jadwal bagi guru dan kepala sekolah', function () {
        foreach ([Peran::Guru, Peran::KepalaSekolah, Peran::Waka] as $peran) {
            $user = User::factory()->create();
            $user->assignRole($peran->value);

            $this->actingAs($user)->get(JadwalPelajaranResource::getUrl())->assertForbidden();
        }
    });

    it('menambah jadwal lewat form', function () {
        Livewire::test(ManageJadwalPelajarans::class)
            ->callAction('create', dataJadwal($this->d))
            ->assertHasNoFormErrors();

        expect(JadwalPelajaran::query()->count())->toBe(1);
    });

    it('form jadwal menampilkan pesan bentrok guru', function () {
        JadwalPelajaran::query()->create(dataJadwal($this->d));

        Livewire::test(ManageJadwalPelajarans::class)
            ->callAction('create', dataJadwal($this->d, ['kelas_id' => $this->d['k2']->id]))
            ->assertHasFormErrors(['guru_id']);

        expect(JadwalPelajaran::query()->count())->toBe(1);
    });

    it('form jam pelajaran menolak jam yang tumpang tindih', function () {
        Livewire::test(ManageJamPelajarans::class)
            ->callAction('create', ['urutan' => 9, 'jenis' => 'pelajaran', 'jam_mulai' => '07:30', 'jam_selesai' => '08:15'])
            ->assertHasFormErrors(['jam_selesai']);

        Livewire::test(ManageJamPelajarans::class)
            ->callAction('create', ['urutan' => 9, 'jenis' => 'pelajaran', 'jam_mulai' => '09:30', 'jam_selesai' => '10:15'])
            ->assertHasNoFormErrors();

        expect(JamPelajaran::query()->where('urutan', 9)->exists())->toBeTrue();
    });

    it('jadwal dapat disaring per kelas dan hari', function () {
        $a = JadwalPelajaran::query()->create(dataJadwal($this->d));
        $b = JadwalPelajaran::query()->create(dataJadwal($this->d, ['kelas_id' => $this->d['k2']->id, 'guru_id' => $this->d['siti']->id, 'hari' => Hari::Rabu->value]));

        Livewire::test(ManageJadwalPelajarans::class)
            ->filterTable('kelas_id', $this->d['k1']->id)
            ->assertCanSeeTableRecords([$a])->assertCanNotSeeTableRecords([$b])
            ->removeTableFilter('kelas_id')
            ->filterTable('hari', Hari::Rabu->value)
            ->assertCanSeeTableRecords([$b])->assertCanNotSeeTableRecords([$a]);
    });
});
