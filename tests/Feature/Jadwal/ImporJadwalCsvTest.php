<?php

use App\Actions\Impor\AjukanPenerapanImpor;
use App\Actions\Impor\BuatPratinjauImpor;
use App\Enums\JenisImpor;
use App\Enums\Peran;
use App\Filament\Resources\Impors\Pages\ManageImpors;
use App\Models\AuditLog;
use App\Models\Guru;
use App\Models\Impor;
use App\Models\JadwalPelajaran;
use App\Models\MataPelajaran;
use App\Models\TahunAjaran;
use App\Models\User;
use Database\Seeders\PeranDanIzinSeeder;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

require_once __DIR__.'/DasarJadwal.php';

beforeEach(function () {
    Storage::fake('local');
    $this->d = siapkanJadwal();
});

function pratinjauJadwal(string $isi): Impor
{
    $path = 'impor/jadwal-'.uniqid().'.csv';
    Storage::disk('local')->put($path, $isi);

    return app(BuatPratinjauImpor::class)->jalankan($path, 'jadwal.csv', JenisImpor::Jadwal);
}

function terapkanJadwal(Impor $impor): Impor
{
    return app(AjukanPenerapanImpor::class)->jalankan($impor)->refresh();
}

function csvJadwal(array $baris, string $pemisah = ','): string
{
    $out = ['kelas'.$pemisah.'hari'.$pemisah.'jam_ke'.$pemisah.'mata_pelajaran'.$pemisah.'guru'];
    foreach ($baris as $b) {
        $out[] = implode($pemisah, $b);
    }

    return implode("\n", $out)."\n";
}

it('pratinjau menghitung baris baru dan mapel baru tanpa menulis data', function () {
    $impor = pratinjauJadwal(csvJadwal([
        ['X E-1', 'Senin', '1', 'Matematika', 'Budi Santoso'],
        ['X E-1', 'Senin', '2', 'Fisika', 'Siti Aminah'],
    ]));

    expect($impor->status)->toBe('pratinjau')
        ->and($impor->ringkasan['total'])->toBe(2)
        ->and($impor->ringkasan['baru'])->toBe(2)
        ->and($impor->ringkasan['mapel_baru'])->toBe(['Fisika'])
        ->and(JadwalPelajaran::query()->count())->toBe(0)
        ->and(MataPelajaran::query()->where('nama', 'Fisika')->exists())->toBeFalse();
});

it('menerapkan impor: jadwal dibuat dan mapel baru ditambahkan', function () {
    $impor = terapkanJadwal(pratinjauJadwal(csvJadwal([
        ['X E-1', 'Senin', '1', 'Matematika', 'Budi Santoso'],
        ['X E-2', 'Selasa', '3', 'Fisika', 'Siti Aminah'],
    ])));

    expect($impor->status)->toBe('selesai')->and($impor->path)->toBeNull();

    $j = JadwalPelajaran::query()->with(['kelas', 'guru', 'mataPelajaran', 'jamPelajaran'])->orderBy('id')->get();
    expect($j)->toHaveCount(2)
        ->and($j[0]->kelas->nama)->toBe('X E-1')
        ->and($j[0]->namaHari())->toBe('Senin')
        ->and($j[0]->jamPelajaran->urutan)->toBe(1)
        ->and($j[0]->mataPelajaran->nama)->toBe('Matematika')
        ->and($j[0]->guru->nama)->toBe('Budi Santoso')
        ->and($j[1]->mataPelajaran->nama)->toBe('Fisika')
        ->and(MataPelajaran::query()->count())->toBe(3);
});

it('membaca pemisah titik koma, tab, dan BOM UTF-8', function () {
    foreach ([';', "\t"] as $pemisah) {
        $isi = "\xEF\xBB\xBF".csvJadwal([['X E-1', 'Rabu', '1', 'Matematika', 'Budi Santoso']], $pemisah);
        $impor = pratinjauJadwal($isi);

        expect($impor->ringkasan['baru'])->toBe(1, 'pemisah '.json_encode($pemisah));
    }
});

it('menerima nama hari dan nama kolom dalam berbagai tulisan', function () {
    $isi = "Rombel;Hari;Jam Ke-;Mapel;Nama Guru\n"
        ."X E-1;senin;1;Matematika;Budi Santoso\n"
        ."X E-1;JUMAT;2;Matematika;Budi Santoso\n"
        ."X E-1;3;3;Matematika;Budi Santoso\n"
        ."X E-1;Jum'at;1;Biologi;Siti Aminah\n";

    $impor = pratinjauJadwal($isi);

    expect($impor->status)->toBe('pratinjau')
        ->and($impor->ringkasan['baru'])->toBe(4);
});

it('mencocokkan guru lewat NIP atau kode aSc dan mapel lewat kode', function () {
    $impor = terapkanJadwal(pratinjauJadwal(csvJadwal([
        ['X E-1', 'Senin', '1', 'MTK', '198001012005011001'],
        ['X E-1', 'Senin', '2', 'Biologi', 'DWL'],
    ])));

    $j = JadwalPelajaran::query()->orderBy('id')->get();
    expect($impor->ringkasan['baru'])->toBe(2)
        ->and($j[0]->guru_id)->toBe($this->d['budi']->id)
        ->and($j[0]->mata_pelajaran_id)->toBe($this->d['mtk']->id)
        ->and($j[1]->guru_id)->toBe($this->d['dewi']->id)
        ->and(MataPelajaran::query()->count())->toBe(2);
});

it('idempotent: impor ulang berkas yang sama tidak mengubah data', function () {
    $isi = csvJadwal([
        ['X E-1', 'Senin', '1', 'Matematika', 'Budi Santoso'],
        ['X E-2', 'Senin', '2', 'Biologi', 'Siti Aminah'],
    ]);
    terapkanJadwal(pratinjauJadwal($isi));
    $jumlah = JadwalPelajaran::query()->count();

    $ulang = terapkanJadwal(pratinjauJadwal($isi));

    expect($ulang->ringkasan['baru'])->toBe(0)
        ->and($ulang->ringkasan['berubah'])->toBe(0)
        ->and($ulang->ringkasan['tetap'])->toBe(2)
        ->and(JadwalPelajaran::query()->count())->toBe($jumlah);
});

it('mendeteksi perubahan guru atau mapel pada slot yang sama', function () {
    terapkanJadwal(pratinjauJadwal(csvJadwal([['X E-1', 'Senin', '1', 'Matematika', 'Budi Santoso']])));

    $pratinjau = pratinjauJadwal(csvJadwal([['X E-1', 'Senin', '1', 'Matematika', 'Siti Aminah']]));
    expect($pratinjau->ringkasan['berubah'])->toBe(1);
    terapkanJadwal($pratinjau);

    expect(JadwalPelajaran::query()->count())->toBe(1)
        ->and(JadwalPelajaran::query()->first()->guru_id)->toBe($this->d['siti']->id);
});

it('tidak menghapus jadwal yang tidak ada di berkas', function () {
    terapkanJadwal(pratinjauJadwal(csvJadwal([['X E-1', 'Senin', '1', 'Matematika', 'Budi Santoso']])));

    terapkanJadwal(pratinjauJadwal(csvJadwal([['X E-2', 'Selasa', '2', 'Biologi', 'Siti Aminah']])));

    expect(JadwalPelajaran::query()->count())->toBe(2);
});

it('melaporkan baris bermasalah per baris dan tetap memproses baris lain', function () {
    $impor = pratinjauJadwal(csvJadwal([
        ['X E-1', 'Senin', '1', 'Matematika', 'Budi Santoso'],
        ['XII Z-9', 'Senin', '2', 'Matematika', 'Budi Santoso'],
        ['X E-1', 'Harimau', '2', 'Matematika', 'Budi Santoso'],
        ['X E-1', 'Senin', '99', 'Matematika', 'Budi Santoso'],
        ['X E-1', 'Senin', '4', 'Matematika', 'Budi Santoso'],
        ['X E-1', 'Selasa', '1', '', 'Budi Santoso'],
        ['X E-1', 'Selasa', '2', 'Matematika', 'Guru Tidak Ada'],
    ]));

    $pesan = collect($impor->masalah)->pluck('pesan')->join(' | ');

    expect($impor->ringkasan['baru'])->toBe(1)
        ->and($impor->ringkasan['bermasalah'])->toBe(6)
        ->and($pesan)->toContain('Kelas "XII Z-9" tidak ditemukan')
        ->toContain('Hari "Harimau" tidak dikenali')
        ->toContain('Jam ke-"99" tidak ada')
        ->toContain('waktu istirahat')
        ->toContain('Mata pelajaran kosong')
        ->toContain('Guru "Guru Tidak Ada" tidak ditemukan')
        ->and(collect($impor->masalah)->pluck('baris')->all())->toBe([3, 4, 5, 6, 7, 8]);
});

it('menolak nama guru yang dipakai lebih dari satu guru', function () {
    Guru::query()->create(['nama' => 'Budi Santoso', 'nik' => '99']);

    $impor = pratinjauJadwal(csvJadwal([['X E-1', 'Senin', '1', 'Matematika', 'Budi Santoso']]));

    expect($impor->ringkasan['bermasalah'])->toBe(1)
        ->and($impor->masalah[0]['pesan'])->toContain('lebih dari satu guru');
});

it('mendeteksi bentrok guru dan kelas di dalam berkas', function () {
    $impor = pratinjauJadwal(csvJadwal([
        ['X E-1', 'Senin', '1', 'Matematika', 'Budi Santoso'],
        ['X E-2', 'Senin', '1', 'Biologi', 'Budi Santoso'],
        ['X E-1', 'Senin', '1', 'Biologi', 'Siti Aminah'],
    ]));

    expect($impor->ringkasan['baru'])->toBe(1)
        ->and($impor->ringkasan['bermasalah'])->toBe(2)
        ->and($impor->masalah[0]['pesan'])->toContain('sudah dijadwalkan')->toContain('baris 2')
        ->and($impor->masalah[1]['pesan'])->toContain('sudah ada di baris 2');
});

it('mendeteksi bentrok dengan jadwal yang sudah ada', function () {
    JadwalPelajaran::query()->create([
        'kelas_id' => $this->d['k1']->id, 'mata_pelajaran_id' => $this->d['mtk']->id, 'guru_id' => $this->d['budi']->id,
        'hari' => 1, 'jam_pelajaran_id' => $this->d['jam'][1]->id,
    ]);

    $impor = terapkanJadwal(pratinjauJadwal(csvJadwal([['X E-2', 'Senin', '1', 'Biologi', 'Budi Santoso']])));

    expect($impor->ringkasan['bermasalah'])->toBe(1)
        ->and($impor->masalah[0]['pesan'])->toContain('Bentrok')->toContain('X E-1')
        ->and(JadwalPelajaran::query()->count())->toBe(1);
});

it('gagal dengan pesan jelas bila kolom wajib hilang', function () {
    $impor = pratinjauJadwal("kelas,hari,guru\nX E-1,Senin,Budi Santoso\n");

    expect($impor->status)->toBe('gagal')
        ->and($impor->pesan_gagal)->toContain('Kolom wajib tidak ditemukan')->toContain('jam')->toContain('mapel');
});

it('gagal bila belum ada tahun ajaran aktif', function () {
    TahunAjaran::query()->update(['aktif' => false]);

    $impor = pratinjauJadwal(csvJadwal([['X E-1', 'Senin', '1', 'Matematika', 'Budi Santoso']]));

    expect($impor->status)->toBe('gagal')->and($impor->pesan_gagal)->toContain('tahun ajaran aktif');
});

it('gagal bila berkas kosong', function () {
    expect(pratinjauJadwal('')->pesan_gagal)->toContain('kosong');
});

it('melewati baris kosong di tengah berkas', function () {
    $impor = pratinjauJadwal("kelas,hari,jam_ke,mata_pelajaran,guru\n\nX E-1,Senin,1,Matematika,Budi Santoso\n,,,,\n");

    expect($impor->ringkasan['total'])->toBe(1)->and($impor->ringkasan['baru'])->toBe(1);
});

it('mencatat audit dan menghapus berkas setelah diterapkan', function () {
    $pratinjau = pratinjauJadwal(csvJadwal([['X E-1', 'Senin', '1', 'Matematika', 'Budi Santoso']]));
    $path = $pratinjau->path;

    terapkanJadwal($pratinjau);

    Storage::disk('local')->assertMissing($path);
    expect(AuditLog::query()->where('aksi', 'impor.terapkan')->exists())->toBeTrue();
});

describe('halaman impor', function () {
    beforeEach(function () {
        $this->seed(PeranDanIzinSeeder::class);
        $this->admin = User::factory()->create();
        $this->admin->assignRole(Peran::AdminTu->value);
        $this->actingAs($this->admin);
        Filament::setCurrentPanel('admin');
    });

    it('mengunggah CSV jadwal menghasilkan pratinjau', function () {
        $berkas = UploadedFile::fake()->createWithContent('jadwal.csv', csvJadwal([['X E-1', 'Senin', '1', 'Matematika', 'Budi Santoso']]));

        Livewire::test(ManageImpors::class)
            ->callAction('impor_baru', ['jenis' => 'jadwal', 'berkas' => $berkas])
            ->assertHasNoFormErrors();

        $impor = Impor::query()->firstOrFail();
        expect($impor->jenis)->toBe('jadwal')->and($impor->status)->toBe('pratinjau')->and($impor->ringkasan['baru'])->toBe(1);
    });

    it('menolak berkas xlsx untuk jenis jadwal dan csv untuk jenis Dapodik', function () {
        $xlsx = UploadedFile::fake()->createWithContent('jadwal.xlsx', 'bukan csv');
        Livewire::test(ManageImpors::class)->callAction('impor_baru', ['jenis' => 'jadwal', 'berkas' => $xlsx]);

        $csv = UploadedFile::fake()->createWithContent('guru.csv', 'a,b');
        Livewire::test(ManageImpors::class)->callAction('impor_baru', ['jenis' => 'guru', 'berkas' => $csv]);

        expect(Impor::query()->count())->toBe(0);
    });

    it('menerapkan impor jadwal lewat aksi tabel', function () {
        $impor = pratinjauJadwal(csvJadwal([['X E-1', 'Senin', '1', 'Matematika', 'Budi Santoso']]));

        Livewire::test(ManageImpors::class)->callTableAction('terapkan', $impor);

        expect($impor->refresh()->status)->toBe('selesai')->and(JadwalPelajaran::query()->count())->toBe(1);
    });

    it('mengunduh template CSV jadwal yang dapat dibaca importer', function () {
        $respons = $this->get(route('template-jadwal.unduh'));
        $respons->assertOk()->assertDownload('template-jadwal.csv');

        $isi = $respons->streamedContent();
        expect($isi)->toContain('kelas,hari,jam_ke,mata_pelajaran,guru');

        // Template tanpa baris data: dapat dibaca tanpa error dan tanpa menghasilkan baris.
        $impor = pratinjauJadwal($isi);
        expect($impor->status)->toBe('pratinjau')->and($impor->ringkasan['total'])->toBe(0);
    });

    it('template jadwal hanya untuk pengelola jadwal', function () {
        $guru = User::factory()->create();
        $guru->assignRole(Peran::Guru->value);

        $this->actingAs($guru)->get(route('template-jadwal.unduh'))->assertForbidden();
    });
});
