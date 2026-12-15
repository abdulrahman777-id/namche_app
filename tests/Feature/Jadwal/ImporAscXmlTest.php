<?php

use App\Actions\Impor\AjukanPenerapanImpor;
use App\Actions\Impor\BuatPratinjauImpor;
use App\Enums\JenisImpor;
use App\Imports\Jadwal\ImporAscXml;
use App\Models\Guru;
use App\Models\Impor;
use App\Models\JadwalPelajaran;
use App\Models\MataPelajaran;
use Illuminate\Support\Facades\Storage;
use Tests\Support\BerkasAsc;

require_once __DIR__.'/DasarJadwal.php';

beforeEach(function () {
    Storage::fake('local');
    $this->d = siapkanJadwal();
});

function pratinjauAsc(array $guru, array $kartu, array $pelajaran = [], array $periode = []): Impor
{
    $path = 'impor/asc-'.uniqid().'.xml';
    BerkasAsc::buat(
        Storage::disk('local')->path($path),
        $periode ?: [1 => ['7:00', '7:45'], 2 => ['7:45', '8:30'], 3 => ['8:30', '9:15']],
        ['M1' => 'Matematika', 'M2' => ' Fisika ', 'M3' => 'Pendidikan Agama'],
        $guru,
        ['C1' => '10 E-1', 'C2' => 'X E-2'],
        $pelajaran ?: [['L1', 'M1', ['C1'], ['G1']], ['L2', 'M2', ['C1'], ['G2']], ['L3', 'M1', ['C2'], ['G1']]],
        $kartu,
    );

    return app(BuatPratinjauImpor::class)->jalankan($path, 'asc.xml', JenisImpor::AscXml);
}

function terapkanAsc(Impor $impor): Impor
{
    return app(AjukanPenerapanImpor::class)->jalankan($impor)->refresh();
}

$guruAsc = ['G1' => 'Budi Santoso, S.Pd., M.Pd', 'G2' => 'Siti Aminah, S.Pd.', 'G3' => 'Dewi L.'];
$kartuAsc = [['L1', 1, '10000'], ['L2', 2, '10000'], ['L3', 1, '01000']];

it('pratinjau tidak menyimpan; terapkan membuat jadwal, mencocokkan kelas romawi dan guru tanpa gelar', function () use ($guruAsc, $kartuAsc) {
    $impor = pratinjauAsc($guruAsc, $kartuAsc);

    expect($impor->status)->toBe('pratinjau')->and($impor->ringkasan['total'])->toBe(3)->and($impor->ringkasan['baru'])->toBe(3)
        ->and($impor->ringkasan['bermasalah'])->toBe(0)->and($impor->ringkasan['mapel_baru'])->toBe(['Fisika'])
        ->and(JadwalPelajaran::query()->count())->toBe(0);

    terapkanAsc($impor);

    $j = JadwalPelajaran::query()->where('kelas_id', $this->d['k1']->id)->where('hari', 1)->where('jam_pelajaran_id', $this->d['jam'][1]->id)->first();
    expect(JadwalPelajaran::query()->count())->toBe(3)->and($j->guru_id)->toBe($this->d['budi']->id)->and($j->mata_pelajaran_id)->toBe($this->d['mtk']->id)
        ->and(JadwalPelajaran::query()->where('kelas_id', $this->d['k2']->id)->where('hari', 2)->count())->toBe(1)
        ->and(MataPelajaran::query()->where('nama', 'Fisika')->exists())->toBeTrue();
});

it('impor ulang berkas yang sama tidak mengubah apa pun', function () use ($guruAsc, $kartuAsc) {
    terapkanAsc(pratinjauAsc($guruAsc, $kartuAsc));
    $ulang = terapkanAsc(pratinjauAsc($guruAsc, $kartuAsc));

    expect($ulang->ringkasan['tetap'])->toBe(3)->and($ulang->ringkasan['baru'])->toBe(0)->and(JadwalPelajaran::query()->count())->toBe(3);
});

it('satu kartu dengan beberapa hari membentuk satu jadwal per hari', function () use ($guruAsc) {
    $impor = pratinjauAsc($guruAsc, [['L1', 1, '10100']], [['L1', 'M1', ['C1'], ['G1']]]);

    expect($impor->ringkasan['baru'])->toBe(2);
    terapkanAsc($impor);
    expect(JadwalPelajaran::query()->pluck('hari')->sort()->values()->all())->toBe([1, 3]);
});

it('guru dicocokkan lewat kode aSc dan "A / B" memakai orang pertama yang dikenali', function () {
    $impor = pratinjauAsc(['G1' => 'DWL', 'G2' => 'Tidak Dikenal / Siti Aminah, S.Pd.'], [['L1', 1, '10000'], ['L2', 2, '10000']]);

    expect($impor->ringkasan['baru'])->toBe(2)->and($impor->ringkasan['bermasalah'])->toBe(0)->and($impor->ringkasan['peringatan'])->toBe(1)
        ->and(collect($impor->masalah)->pluck('pesan')->join(' '))->toContain('lebih dari satu guru');
    terapkanAsc($impor);
    expect(JadwalPelajaran::query()->where('hari', 1)->first()->guru_id)->toBe($this->d['dewi']->id)
        ->and(JadwalPelajaran::query()->where('jam_pelajaran_id', $this->d['jam'][2]->id)->first()->guru_id)->toBe($this->d['siti']->id);
});

it('pelajaran agama dengan beberapa guru tanpa isian agama hanya mencatat guru pertama dan memberi peringatan', function () use ($guruAsc) {
    $impor = pratinjauAsc($guruAsc, [['L1', 1, '10000']], [['L1', 'M3', ['C1'], ['G1', 'G2']]]);

    expect($impor->ringkasan['baru'])->toBe(1)->and($impor->ringkasan['peringatan'])->toBe(3)
        ->and(collect($impor->masalah)->pluck('pesan')->join(' | '))->toContain('belum dikenali atau belum diisi agamanya')->toContain('Budi Santoso, S.Pd., M.Pd ; Siti Aminah, S.Pd.');
    terapkanAsc($impor);
    expect(JadwalPelajaran::query()->first()->guru_id)->toBe($this->d['budi']->id);
});

it('guru atau kelas yang tidak dikenal dilaporkan per baris dan dilewati', function () {
    $impor = pratinjauAsc(['G1' => 'Orang Asing, S.Pd.', 'G2' => 'Siti Aminah'], [['L1', 1, '10000'], ['L2', 2, '10000']]);

    expect($impor->ringkasan['baru'])->toBe(1)->and($impor->ringkasan['bermasalah'])->toBe(1)
        ->and(collect($impor->masalah)->pluck('pesan')->join(' '))->toContain('Orang Asing')->toContain('tidak ditemukan');
});

it('gagal dengan pesan jelas bila jam pelajaran belum ada atau berkas bukan aSc', function () use ($guruAsc) {
    $impor = pratinjauAsc($guruAsc, [['L1', 1, '10000'], ['L2', 7, '10000']], [], [1 => ['7:00', '7:45'], 7 => ['12:15', '13:00']]);
    expect($impor->status)->toBe('gagal')->and($impor->pesan_gagal)->toContain('Jam pelajaran ke-7 pada Senin');

    $istirahat = pratinjauAsc($guruAsc, [['L1', 4, '10000']], [], [4 => ['9:15', '9:30']]);
    expect($istirahat->status)->toBe('gagal')->and($istirahat->pesan_gagal)->toContain('ke-4');

    Storage::disk('local')->put('impor/bukan.xml', '<html><body>bukan aSc</body></html>');
    $bukan = app(BuatPratinjauImpor::class)->jalankan('impor/bukan.xml', 'bukan.xml', JenisImpor::AscXml);
    expect($bukan->status)->toBe('gagal')->and($bukan->pesan_gagal)->toContain('bukan ekspor XML aSc');
});

it('memperingatkan bila waktu jam di aSc berbeda dengan tabel jam pelajaran', function () use ($guruAsc) {
    $impor = pratinjauAsc($guruAsc, [['L1', 1, '10000']], [['L1', 'M1', ['C1'], ['G1']]], [1 => ['7:10', '7:55']]);

    expect($impor->ringkasan['baru'])->toBe(1)->and($impor->ringkasan['peringatan'])->toBe(1)
        ->and(collect($impor->masalah)->first()['pesan'])->toContain('07:10–07:55')->toContain('07:00–07:45');
});

it('nama tanpa gelar membuang gelar depan/belakang dan tanda baca', function () {
    expect(ImporAscXml::tanpaGelar('Sri Moerni, S.Pd., M.Pd'))->toBe('sri moerni')
        ->and(ImporAscXml::tanpaGelar('Yohanes Natalis. S.Ag'))->toBe('yohanes natalis')
        ->and(ImporAscXml::tanpaGelar('Hafidh Ibnu Setiawan, S.Pd. Gr'))->toBe('hafidh ibnu setiawan')
        ->and(ImporAscXml::tanpaGelar('Dra. Sri Lestari, M.Si.'))->toBe('sri lestari')
        ->and(ImporAscXml::tanpaGelar('RR Wuri Handarini, S.Si.'))->toBe('rr wuri handarini');
});

it('nama yang cocok lebih dari satu guru ditolak, bukan ditebak', function () {
    Guru::query()->create(['nama' => 'Budi Santoso, S.Pd.', 'nik' => '99']);
    $impor = pratinjauAsc(['G1' => 'Budi Santoso, M.Pd', 'G2' => 'Siti Aminah'], [['L1', 1, '10000']], [['L1', 'M1', ['C1'], ['G1']]]);

    expect($impor->ringkasan['bermasalah'])->toBe(1)->and(collect($impor->masalah)->first()['pesan'])->toContain('lebih dari satu guru');
});
