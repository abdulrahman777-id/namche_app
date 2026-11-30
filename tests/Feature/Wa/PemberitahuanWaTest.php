<?php

use App\Actions\Izin\AjukanIzinHarian;
use App\Actions\Izin\AjukanIzinPerJam;
use App\Actions\Izin\PutuskanIzin;
use App\Actions\Presensi\KoreksiPresensi;
use App\Actions\Presensi\SimpanSesiGuru;
use App\Enums\JenisIzin;
use App\Enums\KejadianWa;
use App\Enums\StatusIzin;
use App\Enums\StatusPresensi;
use App\Models\NotifikasiWa;
use App\Models\OrangTua;
use App\Models\Presensi;
use App\Services\Fonnte\AntreanWa;
use App\Services\PengaturanSekolah;
use Database\Seeders\PeranDanIzinSeeder;
use Illuminate\Support\Carbon;

require_once __DIR__.'/DasarWa.php';

beforeEach(function () {
    $this->seed(PeranDanIzinSeeder::class);
    $this->d = siapkanIzin();
    $this->ibuAni = OrangTua::query()->where('siswa_id', $this->d['siswa']['Ani']->id)->first();
    $this->ajukan = fn (JenisIzin $j = JenisIzin::Sakit) => app(AjukanIzinHarian::class)
        ->jalankan($this->d['userOrtuAni'], $this->d['siswa']['Ani'], $j, SENIN_UJI, SENIN_UJI, 'Demam tinggi');
    $this->perJam = fn () => app(AjukanIzinPerJam::class)
        ->jalankan($this->d['userAni'], $this->d['siswa']['Ani'], SENIN_UJI, [$this->d['jadwal']->id, $this->d['jadwal2']->id], 'Latihan lomba');
    $this->simpan = fn (array $status, $sesi = null, $guru = null) => app(SimpanSesiGuru::class)
        ->jalankan($sesi ?? $this->d['sesi'], $guru ?? $this->d['userBudi'], $status, ['materi' => 'Persamaan linear']);
});

afterEach(fn () => Carbon::setTestNow());

describe('siswa alpa', function () {
    it('mengabari orang tua bernomor terverifikasi saat guru menyimpan alpa', function () {
        verifikasiOrangTua($this->ibuAni, '081234567801');

        ($this->simpan)([$this->d['siswa']['Ani']->id => ['status' => 'alpa'], $this->d['siswa']['Budi']->id => ['status' => 'hadir']]);

        $pesan = NotifikasiWa::query()->get();
        expect($pesan)->toHaveCount(1)
            ->and($pesan[0]->kejadian)->toBe(KejadianWa::Alpa)
            ->and($pesan[0]->target)->toBe('6281234567801')
            ->and($pesan[0]->siswa_id)->toBe($this->d['siswa']['Ani']->id)
            ->and($pesan[0]->pesan)->toContain('Ani')->toContain('X E-1')->toContain('07-12-2026')->toContain('jam ke-1')->toContain('Matematika');
    });

    it('tidak mengirim ke nomor yang belum terverifikasi', function () {
        $this->ibuAni->update(['no_wa' => '081234567801']);

        ($this->simpan)([$this->d['siswa']['Ani']->id => ['status' => 'alpa']]);

        expect(NotifikasiWa::count())->toBe(0);
    });

    it('hanya satu pesan per siswa per hari walau disimpan ulang atau alpa di jam lain', function () {
        verifikasiOrangTua($this->ibuAni);
        ($this->simpan)([$this->d['siswa']['Ani']->id => ['status' => 'alpa']]);
        ($this->simpan)([$this->d['siswa']['Ani']->id => ['status' => 'alpa'], $this->d['siswa']['Budi']->id => ['status' => 'hadir']]);
        ($this->simpan)([$this->d['siswa']['Ani']->id => ['status' => 'alpa']], $this->d['sesi2'], $this->d['userDewi']);

        expect(NotifikasiWa::count())->toBe(1);
    });

    it('status selain alpa tidak memicu pesan', function () {
        verifikasiOrangTua($this->ibuAni);

        ($this->simpan)([$this->d['siswa']['Ani']->id => ['status' => 'sakit'], $this->d['siswa']['Budi']->id => ['status' => 'izin']]);

        expect(NotifikasiWa::count())->toBe(0);
    });

    it('koreksi wali kelas menjadi alpa juga memberi tahu orang tua', function () {
        verifikasiOrangTua($this->ibuAni);
        ($this->simpan)([]);

        app(KoreksiPresensi::class)->jalankan($this->d['sesi'], $this->d['siswa']['Ani'], StatusPresensi::Alpa, 'Terlambat lebih dari 30 menit', $this->d['userSiti']);

        expect(NotifikasiWa::query()->where('kejadian', 'alpa')->count())->toBe(1);
    });

    it('presensi tetap tersimpan walau antrean WhatsApp bermasalah', function () {
        verifikasiOrangTua($this->ibuAni);
        $this->mock(AntreanWa::class, function ($mock) {
            $mock->shouldReceive('nomorOrangTua')->andThrow(new RuntimeException('antrean rusak'));
        });

        ($this->simpan)([$this->d['siswa']['Ani']->id => ['status' => 'alpa']]);

        expect(Presensi::query()->where('siswa_id', $this->d['siswa']['Ani']->id)->value('status'))->toBe(StatusPresensi::Alpa);
    });

    it('tidak mengantre saat pengiriman dinonaktifkan global', function () {
        verifikasiOrangTua($this->ibuAni);
        app(PengaturanSekolah::class)->simpan('wa.aktif', '0');

        ($this->simpan)([$this->d['siswa']['Ani']->id => ['status' => 'alpa']]);

        expect(NotifikasiWa::count())->toBe(0);
    });

    it('tanpa token pesan tetap diantrekan dan menunggu', function () {
        verifikasiOrangTua($this->ibuAni);

        ($this->simpan)([$this->d['siswa']['Ani']->id => ['status' => 'alpa']]);

        expect(NotifikasiWa::query()->first()->status->value)->toBe('menunggu');
    });
});

describe('keputusan izin', function () {
    it('izin harian disetujui dikabarkan ke orang tua sekali', function () {
        verifikasiOrangTua($this->ibuAni);
        $izin = ($this->ajukan)();

        app(PutuskanIzin::class)->harian($this->d['userSiti'], $izin, true);

        $pesan = NotifikasiWa::query()->where('kejadian', 'izin_harian_disetujui')->get();
        expect($pesan)->toHaveCount(1)
            ->and($pesan[0]->pengajuan_izin_id)->toBe($izin->id)
            ->and($pesan[0]->pesan)->toContain('Ani')->toContain('DISETUJUI')->toContain('07-12-2026');
    });

    it('izin harian ditolak membawa catatan penolak', function () {
        verifikasiOrangTua($this->ibuAni);
        $izin = ($this->ajukan)();

        app(PutuskanIzin::class)->harian($this->d['userSiti'], $izin, false, 'Surat dokter belum diterima');

        $pesan = NotifikasiWa::query()->where('kejadian', 'izin_harian_ditolak')->first();
        expect($pesan->pesan)->toContain('DITOLAK')->toContain('Surat dokter belum diterima');
    });

    it('izin per jam hanya dikabarkan saat keputusan akhir, memuat jam yang disetujui', function () {
        verifikasiOrangTua($this->ibuAni);
        $izin = ($this->perJam)();
        $jam = $izin->jam()->orderBy('id')->get();

        app(PutuskanIzin::class)->jam($this->d['userBudi'], $jam[0], true);
        app(PutuskanIzin::class)->piket($this->d['userPiket'], $izin, true);
        expect(NotifikasiWa::query()->where('kejadian', 'like', 'izin_jam%')->count())->toBe(0); // jam ke-2 masih menunggu

        app(PutuskanIzin::class)->jam($this->d['userDewi'], $jam[1], false, 'Ada ulangan');

        $pesan = NotifikasiWa::query()->where('kejadian', 'izin_jam_disetujui')->get();
        expect($izin->fresh()->status)->toBe(StatusIzin::Disetujui)
            ->and($pesan)->toHaveCount(1)
            ->and($pesan[0]->pesan)->toContain('jam ke-1')->toContain('Matematika')->not->toContain('Biologi');
    });

    it('penolakan piket mengabari orang tua bahwa izin per jam ditolak', function () {
        verifikasiOrangTua($this->ibuAni);
        $izin = ($this->perJam)();

        app(PutuskanIzin::class)->piket($this->d['userPiket'], $izin, false, 'Tidak ada bukti kegiatan');

        $pesan = NotifikasiWa::query()->where('kejadian', 'izin_jam_ditolak')->first();
        expect($pesan->pesan)->toContain('DITOLAK')->toContain('Tidak ada bukti kegiatan');
    });

    it('keputusan tetap sah walau notifikasi gagal diantrekan', function () {
        verifikasiOrangTua($this->ibuAni);
        $izin = ($this->ajukan)();
        $this->mock(AntreanWa::class, function ($mock) {
            $mock->shouldReceive('antreKeOrangTua')->andThrow(new RuntimeException('antrean rusak'));
        });

        app(PutuskanIzin::class)->harian($this->d['userSiti'], $izin, true);

        expect($izin->fresh()->status)->toBe(StatusIzin::Disetujui);
    });
});

describe('pengajuan baru ke penyetuju', function () {
    it('izin sakit diberitahukan ke wali kelas siswa', function () {
        nomorGuru($this->d['siti'], '081200000001');
        nomorGuru($this->d['budi'], '081200000002'); // bukan penyetuju izin harian

        ($this->ajukan)();

        $pesan = NotifikasiWa::query()->where('kejadian', 'izin_baru')->get();
        expect($pesan)->toHaveCount(1)->and($pesan[0]->target)->toBe('6281200000001')
            ->and($pesan[0]->pesan)->toContain('Ani')->toContain('Demam tinggi');
    });

    it('dispensasi diberitahukan ke Waka Kesiswaan, bukan wali kelas', function () {
        nomorGuru($this->d['siti'], '081200000001');
        nomorGuru($this->d['wakaKes'], '081200000003');

        ($this->ajukan)(JenisIzin::Dispensasi);

        expect(NotifikasiWa::query()->where('kejadian', 'izin_baru')->pluck('target')->all())->toBe(['6281200000003']);
    });

    it('izin per jam diberitahukan ke guru pengajar tiap jam dan guru piket', function () {
        nomorGuru($this->d['budi'], '081200000002');
        nomorGuru($this->d['dewi'], '081200000004');
        nomorGuru($this->d['piket'], '081200000005');
        nomorGuru($this->d['siti'], '081200000001'); // tidak terkait izin per jam

        ($this->perJam)();

        expect(NotifikasiWa::query()->where('kejadian', 'izin_baru')->pluck('target')->sort()->values()->all())
            ->toBe(['6281200000002', '6281200000004', '6281200000005']);
    });

    it('guru tanpa nomor dilewati dan pengajuan tetap berhasil', function () {
        $izin = ($this->ajukan)();

        expect($izin->exists)->toBeTrue()->and(NotifikasiWa::count())->toBe(0);
    });
});
