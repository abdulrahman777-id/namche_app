<?php

use App\Actions\Impor\AjukanPenerapanImpor;
use App\Actions\Impor\BuatPratinjauImpor;
use App\Enums\Hari;
use App\Enums\JenisImpor;
use App\Filament\Resources\JamPelajarans\Pages\ManageJamPelajarans;
use App\Imports\JamPelajaran\TemplateJamPelajaran;
use App\Models\Impor;
use App\Models\JadwalPelajaran;
use App\Models\JamPelajaran;
use App\Models\User;
use App\Services\Jadwal\CekBentrokJadwal;
use Database\Seeders\PeranDanIzinSeeder;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\BerkasTemplate;

require_once __DIR__.'/DasarJadwal.php';

beforeEach(function () {
    Storage::fake('local');
    $this->seed(PeranDanIzinSeeder::class);
    $this->d = siapkanJadwal();
});

function impurJam(array $baris): Impor
{
    $path = 'impor/jam-'.uniqid().'.xlsx';
    BerkasTemplate::buat(Storage::disk('local')->path($path), TemplateJamPelajaran::KOLOM, array_map(
        fn (array $b) => ['Jam ke-' => $b[0], 'Hari' => $b[1], 'Jenis' => $b[2], 'Jam Mulai' => $b[3], 'Jam Selesai' => $b[4], 'Keterangan' => $b[5] ?? null],
        $baris,
    ));

    return app(BuatPratinjauImpor::class)->jalankan($path, 'jam.xlsx', JenisImpor::JamPelajaran);
}

it('jam lama berlaku setiap hari dan teks harinya benar', function () {
    $jam = $this->d['jam'][1];

    expect($jam->hariTeks())->toBe('Setiap hari')->and($jam->berlakuPada(5))->toBeTrue()
        ->and(JamPelajaran::teksHari(1, 4))->toBe('Senin–Kamis')->and(JamPelajaran::teksHari(5, 5))->toBe('Jumat');
});

it('nomor jam yang sama boleh dipakai pada kelompok hari berbeda, tetapi tidak pada hari yang beririsan', function () {
    $user = User::factory()->create();
    $user->assignRole('super_admin');
    $this->actingAs($user);
    JamPelajaran::query()->whereIn('urutan', [1, 2, 3, 4])->delete();

    Livewire::test(ManageJamPelajarans::class)
        ->callAction('create', ['urutan' => 2, 'jenis' => 'pelajaran', 'hari_mulai' => 1, 'hari_selesai' => 4, 'jam_mulai' => '07:45', 'jam_selesai' => '08:30'])
        ->assertHasNoFormErrors();
    Livewire::test(ManageJamPelajarans::class)
        ->callAction('create', ['urutan' => 2, 'jenis' => 'pelajaran', 'hari_mulai' => 5, 'hari_selesai' => 5, 'jam_mulai' => '07:45', 'jam_selesai' => '08:20'])
        ->assertHasNoFormErrors();
    Livewire::test(ManageJamPelajarans::class)
        ->callAction('create', ['urutan' => 2, 'jenis' => 'pelajaran', 'hari_mulai' => 4, 'hari_selesai' => 5, 'jam_mulai' => '15:00', 'jam_selesai' => '15:30'])
        ->assertHasFormErrors(['urutan']);
    Livewire::test(ManageJamPelajarans::class)
        ->callAction('create', ['urutan' => 3, 'jenis' => 'pelajaran', 'hari_mulai' => 5, 'hari_selesai' => 5, 'jam_mulai' => '08:00', 'jam_selesai' => '08:30'])
        ->assertHasFormErrors(['jam_selesai']);

    expect(JamPelajaran::query()->where('urutan', 2)->count())->toBe(2);
});

it('jadwal tidak boleh memakai jam yang tidak berlaku pada harinya, atau jam kegiatan', function () {
    $senin = JamPelajaran::query()->create(['urutan' => 5, 'hari_mulai' => 1, 'hari_selesai' => 4, 'jam_mulai' => '10:15', 'jam_selesai' => '11:00', 'jenis' => 'pelajaran']);
    $tadarus = JamPelajaran::query()->create(['urutan' => 0, 'hari_mulai' => 1, 'hari_selesai' => 5, 'jam_mulai' => '06:45', 'jam_selesai' => '07:00', 'jenis' => 'kegiatan']);

    $cek = app(CekBentrokJadwal::class);
    expect(implode(' ', $cek->cari($this->d['k1']->id, Hari::Jumat->value, $senin->id, $this->d['budi']->id)))->toContain('hanya berlaku pada Senin–Kamis, bukan Jumat')
        ->and($cek->cari($this->d['k1']->id, Hari::Selasa->value, $senin->id, $this->d['budi']->id))->toBe([])
        ->and(implode(' ', $cek->cari($this->d['k1']->id, Hari::Selasa->value, $tadarus->id, $this->d['budi']->id)))->toContain('adalah kegiatan');
});

it('impor jam memecah jam setiap hari menjadi Senin-Kamis dan Jumat, dan memindahkan jadwal Jumat ke jam Jumat', function () {
    $jumat = JadwalPelajaran::query()->create(['kelas_id' => $this->d['k1']->id, 'mata_pelajaran_id' => $this->d['mtk']->id, 'guru_id' => $this->d['budi']->id, 'hari' => Hari::Jumat->value, 'jam_pelajaran_id' => $this->d['jam'][2]->id]);
    $senin = JadwalPelajaran::query()->create(['kelas_id' => $this->d['k1']->id, 'mata_pelajaran_id' => $this->d['mtk']->id, 'guru_id' => $this->d['budi']->id, 'hari' => Hari::Senin->value, 'jam_pelajaran_id' => $this->d['jam'][2]->id]);
    JamPelajaran::query()->whereIn('urutan', [1, 3, 4])->delete();

    $impor = impurJam([
        [0, 'Senin-Jumat', 'Kegiatan', '06:45', '07:00', 'Tadarus'],
        [2, 'Senin-Kamis', 'Pelajaran', '07:45', '08:30'],
        [2, 'Jumat', 'Pelajaran', '07:45', '08:20'],
        [12, 'Senin–Kamis', 'Istirahat', '10:00', '10:15'],
    ]);
    expect($impor->ringkasan['bermasalah'])->toBe(0)->and($impor->ringkasan['baru'])->toBe(3)->and($impor->ringkasan['berubah'])->toBe(1);

    $impor = app(AjukanPenerapanImpor::class)->jalankan($impor)->refresh();
    expect($impor->ringkasan['jadwal_disesuaikan'] ?? null)->toBe(1);

    $senin2 = JamPelajaran::query()->where('urutan', 2)->where('hari_mulai', 1)->first();
    $jumat2 = JamPelajaran::query()->where('urutan', 2)->where('hari_mulai', 5)->first();
    expect($senin2->hari_selesai)->toBe(4)->and($senin2->id)->toBe($this->d['jam'][2]->id)
        ->and($jumat2->selesai())->toBe('08:20')->and($jumat2->hari_selesai)->toBe(5)
        ->and($senin->refresh()->jam_pelajaran_id)->toBe($senin2->id)
        ->and($jumat->refresh()->jam_pelajaran_id)->toBe($jumat2->id);
});

it('impor jam menolak tumpang tindih pada hari yang sama tetapi menerima waktu yang sama pada hari berbeda', function () {
    JamPelajaran::query()->delete();

    $impor = impurJam([
        [1, 'Senin-Kamis', 'Pelajaran', '07:00', '07:45'],
        [1, 'Jumat', 'Pelajaran', '07:00', '07:45'],
        [2, 'Senin-Kamis', 'Pelajaran', '07:30', '08:15'],
        [3, 'Sabtu-Jumat', 'Pelajaran', '08:00', '08:45'],
    ]);

    expect($impor->ringkasan['baru'])->toBe(1)->and($impor->ringkasan['bermasalah'])->toBe(3)
        ->and(collect($impor->masalah)->pluck('pesan')->join(' | '))->toContain('Tumpang tindih')->toContain('Hari "Sabtu-Jumat" tidak dikenal');
});

it('berkas jam lama tanpa kolom Hari tetap dapat diimpor sebagai setiap hari', function () {
    JamPelajaran::query()->delete();
    $path = 'impor/lama.xlsx';
    BerkasTemplate::buat(Storage::disk('local')->path($path), ['Jam ke-', 'Jenis', 'Jam Mulai', 'Jam Selesai', 'Keterangan'], [['Jam ke-' => 1, 'Jenis' => 'Pelajaran', 'Jam Mulai' => '07:00', 'Jam Selesai' => '07:45', 'Keterangan' => null]]);
    $impor = app(BuatPratinjauImpor::class)->jalankan($path, 'lama.xlsx', JenisImpor::JamPelajaran);
    app(AjukanPenerapanImpor::class)->jalankan($impor);

    $jam = JamPelajaran::query()->sole();
    expect($jam->hari_mulai)->toBe(1)->and($jam->hari_selesai)->toBe(7);
});
