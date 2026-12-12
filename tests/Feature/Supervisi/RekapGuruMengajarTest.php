<?php

use App\Models\JurnalMengajar;
use App\Models\SesiPembelajaran;
use App\Services\Supervisi\RekapGuruMengajar;
use App\Services\Supervisi\SupervisiSesi;
use Database\Seeders\PeranDanIzinSeeder;
use Illuminate\Support\Carbon;

require_once __DIR__.'/../Izin/DasarIzin.php';

function sesiRekap(array $d, string $tanggal, string $status, ?string $kemajuan, ?string $diisi = null, bool $pengganti = false): SesiPembelajaran
{
    $sesi = SesiPembelajaran::query()->where('jadwal_pelajaran_id', $d['jadwal']->id)->whereDate('tanggal', $tanggal)->first()
        ?? SesiPembelajaran::query()->create(['jadwal_pelajaran_id' => $d['jadwal']->id, 'tanggal' => $tanggal, 'kelas_id' => $d['k1']->id, 'guru_id_aktual' => $d['budi']->id, 'status' => 'belum']);
    $sesi->update(['status' => $status, 'diisi_pada' => $diisi, 'guru_id_aktual' => ($pengganti ? $d['dewi'] : $d['budi'])->id]);
    if ($kemajuan !== null) {
        JurnalMengajar::query()->updateOrCreate(['sesi_id' => $sesi->id], ['materi' => 'Materi', 'kemajuan_kelas' => $kemajuan]);
    }

    return $sesi->refresh();
}

beforeEach(function () {
    $this->seed(PeranDanIzinSeeder::class);
    $this->d = siapkanIzin(); // 7 Des 2026 pukul 08:00; sesi 7 Des jam 1 (berakhir 07:45) masih 'belum'
});

afterEach(fn () => Carbon::setTestNow());

it('sesi baru dihitung terisi bila presensi dan kemajuan kelas tersimpan; selainnya jam kosong', function () {
    $lengkap = sesiRekap($this->d, '2026-12-01', 'terisi', 'Bab 1 selesai', '2026-12-01 10:00:00');
    $tanpaKemajuan = sesiRekap($this->d, '2026-12-02', 'terisi', null, '2026-12-02 10:00:00');
    $kemajuanKosong = sesiRekap($this->d, '2026-12-03', 'terisi', '   ', '2026-12-03 10:00:00');

    $supervisi = app(SupervisiSesi::class);

    expect($supervisi->kategoriSesi($lengkap))->toBe('tepat_waktu')
        ->and($supervisi->kategoriSesi($tanpaKemajuan))->toBe('belum_diisi')
        ->and($supervisi->kategoriSesi($kemajuanKosong))->toBe('belum_diisi')
        ->and($lengkap->terisiLengkap())->toBeTrue()
        ->and($tanpaKemajuan->terisiLengkap())->toBeFalse();

    expect($supervisi->hitung(Carbon::parse('2026-12-01'), Carbon::parse('2026-12-07'), null, null))
        ->toMatchArray(['tepat_waktu' => 1, 'belum_diisi' => 3]); // dua tanpa kemajuan + sesi 7 Des yang belum disimpan
});

it('merekap bulan per guru terjadwal: mengajar, digantikan, dan jam kosong', function () {
    sesiRekap($this->d, '2026-12-01', 'selesai', 'Bab 1', '2026-12-01 10:00:00');
    sesiRekap($this->d, '2026-12-02', 'selesai', 'Bab 2', '2026-12-04 09:00:00');           // terlambat
    sesiRekap($this->d, '2026-12-03', 'selesai', 'Bab 3', '2026-12-03 09:00:00', pengganti: true); // digantikan
    sesiRekap($this->d, '2026-12-04', 'terisi', null, '2026-12-04 09:00:00');               // kemajuan kosong: jam kosong
    // 7 Des jam 1 (guru Budi) belum disimpan dan sudah lewat: jam kosong. Jam 2 (Dewi) belum berlangsung.

    $rekap = app(RekapGuruMengajar::class)->bulan(Carbon::parse('2026-12-15'));
    $budi = $rekap->firstWhere('guru_id', $this->d['budi']->id);

    expect($budi)->toMatchArray(['terjadwal' => 5, 'tepat_waktu' => 1, 'terlambat' => 1, 'pengganti' => 1, 'izin' => 0, 'jam_kosong' => 2, 'persen' => 40])
        ->and($rekap->pluck('guru_id')->all())->not->toContain($this->d['dewi']->id);

    expect(app(RekapGuruMengajar::class)->total($rekap))->toBe(['terjadwal' => 5, 'mengajar' => 2, 'pengganti' => 1, 'izin' => 0, 'jam_kosong' => 2, 'persen' => 40]);
});

it('rekap hanya menghitung bulan yang dipilih dan dapat disaring per guru', function () {
    sesiRekap($this->d, '2026-11-30', 'selesai', 'Bab 1', '2026-11-30 10:00:00');
    sesiRekap($this->d, '2026-12-01', 'selesai', 'Bab 1', '2026-12-01 10:00:00');

    $service = app(RekapGuruMengajar::class);

    expect($service->bulan(Carbon::parse('2026-11-10'))->firstWhere('guru_id', $this->d['budi']->id)['terjadwal'])->toBe(1)
        ->and($service->bulan(Carbon::parse('2026-12-10'), $this->d['dewi']->id))->toBeEmpty();
});

it('guru dengan jam kosong terbanyak berada di urutan teratas', function () {
    sesiRekap($this->d, '2026-12-01', 'selesai', 'Bab 1', '2026-12-01 10:00:00');
    $jadwal2 = $this->d['jadwal2'];
    foreach (['2026-12-01', '2026-12-02'] as $tgl) {
        SesiPembelajaran::query()->create(['jadwal_pelajaran_id' => $jadwal2->id, 'tanggal' => $tgl, 'kelas_id' => $this->d['k1']->id, 'guru_id_aktual' => $this->d['dewi']->id, 'status' => 'belum']);
    }

    $rekap = app(RekapGuruMengajar::class)->bulan(Carbon::parse('2026-12-10'));

    expect($rekap->first()['guru_id'])->toBe($this->d['dewi']->id)->and($rekap->first()['jam_kosong'])->toBe(2);
});
