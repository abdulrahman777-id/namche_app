<?php

use App\Actions\Izin\AjukanIzinHarian;
use App\Actions\Izin\BatalkanIzin;
use App\Actions\Izin\PutuskanIzin;
use App\Actions\Presensi\SimpanSesiGuru;
use App\Enums\JenisIzin;
use App\Enums\Peran;
use App\Enums\StatusIzin;
use App\Enums\StatusPresensi;
use App\Livewire\Guru\IsiSesi;
use App\Models\AuditLog;
use App\Models\BidangWaka;
use App\Models\Guru;
use App\Models\JadwalPelajaran;
use App\Models\PenugasanWaka;
use App\Models\Presensi;
use App\Models\SesiPembelajaran;
use App\Models\WaliKelas;
use App\Services\PengaturanSekolah;
use Database\Seeders\PeranDanIzinSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

require_once __DIR__.'/DasarIzin.php';

beforeEach(function () {
    $this->seed(PeranDanIzinSeeder::class);
    $this->d = siapkanIzin();
    $this->ajukan = fn (JenisIzin $jenis = JenisIzin::Sakit, string $mulai = SENIN_UJI, string $selesai = SENIN_UJI, string $alasan = 'Demam tinggi', $user = null, $siswa = null) => app(AjukanIzinHarian::class)->jalankan($user ?? $this->d['userOrtuAni'], $siswa ?? $this->d['siswa']['Ani'], $jenis, $mulai, $selesai, $alasan);
});

afterEach(fn () => Carbon::setTestNow());

describe('pengajuan oleh orang tua', function () {
    it('orang tua mengajukan izin sakit untuk anaknya', function () {
        $izin = ($this->ajukan)();

        expect($izin->status)->toBe(StatusIzin::Diajukan)
            ->and($izin->jenis)->toBe(JenisIzin::Sakit)
            ->and($izin->siswa_id)->toBe($this->d['siswa']['Ani']->id)
            ->and($izin->diajukan_oleh)->toBe($this->d['userOrtuAni']->id)
            ->and($izin->tanggalTampil())->toBe('07-12-2026')
            ->and(AuditLog::query()->where('aksi', 'izin.ajukan')->exists())->toBeTrue();
    });

    it('menampilkan rentang tanggal untuk izin beberapa hari', function () {
        expect(($this->ajukan)(JenisIzin::Izin, '2026-12-07', '2026-12-09')->tanggalTampil())->toBe('07-12-2026 s.d. 09-12-2026');
    });

    it('menolak orang tua mengajukan untuk anak orang lain dan akun selain orang tua', function () {
        expect(fn () => ($this->ajukan)(JenisIzin::Sakit, SENIN_UJI, SENIN_UJI, 'x', $this->d['userOrtuBudi']))->toThrow(AuthorizationException::class)
            ->and(fn () => ($this->ajukan)(JenisIzin::Sakit, SENIN_UJI, SENIN_UJI, 'x', $this->d['userAni']))->toThrow(AuthorizationException::class)
            ->and(fn () => ($this->ajukan)(JenisIzin::Sakit, SENIN_UJI, SENIN_UJI, 'x', $this->d['userBudi']))->toThrow(AuthorizationException::class);
    });

    it('memvalidasi alasan, urutan tanggal, dan jenis', function () {
        expect(fn () => ($this->ajukan)(JenisIzin::Sakit, SENIN_UJI, SENIN_UJI, '   '))->toThrow(ValidationException::class, 'Alasan wajib')
            ->and(fn () => ($this->ajukan)(JenisIzin::Sakit, SENIN_UJI, SENIN_UJI, str_repeat('a', 1001)))->toThrow(ValidationException::class, 'maksimal 1000')
            ->and(fn () => ($this->ajukan)(JenisIzin::Sakit, '2026-12-09', '2026-12-08'))->toThrow(ValidationException::class, 'sebelum tanggal mulai')
            ->and(fn () => ($this->ajukan)(JenisIzin::PerJam))->toThrow(ValidationException::class, 'tidak valid');
    });

    it('izin susulan hanya hingga H+3 dan batasnya dapat diatur', function () {
        // Hari ini Senin 7 Des; mulai Kamis 3 Des = 4 hari lalu: ditolak; Jumat 4 Des = 3 hari lalu: boleh.
        expect(fn () => ($this->ajukan)(JenisIzin::Sakit, '2026-12-03', '2026-12-03'))->toThrow(ValidationException::class, 'paling lama 3 hari')
            ->and(($this->ajukan)(JenisIzin::Sakit, '2026-12-04', '2026-12-04')->exists)->toBeTrue();

        app(PengaturanSekolah::class)->simpan('izin.batas_susulan_hari', 5);
        expect(($this->ajukan)(JenisIzin::Izin, '2026-12-02', '2026-12-02')->exists)->toBeTrue();
    });

    it('membatasi rentang dan tanggal terlalu jauh ke depan', function () {
        expect(fn () => ($this->ajukan)(JenisIzin::Izin, '2026-12-07', '2027-01-20'))->toThrow(ValidationException::class, 'maksimal 30 hari')
            ->and(fn () => ($this->ajukan)(JenisIzin::Izin, '2027-03-01', '2027-03-01'))->toThrow(ValidationException::class, 'terlalu jauh');
    });

    it('menolak pengajuan yang tumpang tindih tetapi mengizinkan setelah yang lama ditolak atau dibatalkan', function () {
        $pertama = ($this->ajukan)(JenisIzin::Sakit, '2026-12-07', '2026-12-08');

        expect(fn () => ($this->ajukan)(JenisIzin::Izin, '2026-12-08', '2026-12-09'))->toThrow(ValidationException::class, 'Sudah ada pengajuan');

        app(BatalkanIzin::class)->jalankan($this->d['userOrtuAni'], $pertama);
        expect(($this->ajukan)(JenisIzin::Izin, '2026-12-08', '2026-12-09')->exists)->toBeTrue();
    });
});

describe('persetujuan', function () {
    it('wali kelas menyetujui izin sakit anak di kelasnya', function () {
        $izin = ($this->ajukan)();

        $hasil = app(PutuskanIzin::class)->harian($this->d['userSiti'], $izin, true);

        expect($hasil->status)->toBe(StatusIzin::Disetujui)
            ->and($hasil->diputuskan_pada)->not->toBeNull()
            ->and($hasil->persetujuan)->toHaveCount(1)
            ->and($hasil->persetujuan->first()->peran_penyetuju->value)->toBe('wali_kelas')
            ->and(AuditLog::query()->where('aksi', 'izin.setujui')->exists())->toBeTrue();
    });

    it('penolakan wajib disertai catatan dan menghasilkan status ditolak', function () {
        $izin = ($this->ajukan)(JenisIzin::Izin);

        expect(fn () => app(PutuskanIzin::class)->harian($this->d['userSiti'], $izin, false, '  '))->toThrow(ValidationException::class, 'Penolakan wajib');
        expect($izin->refresh()->status)->toBe(StatusIzin::Diajukan);

        $hasil = app(PutuskanIzin::class)->harian($this->d['userSiti'], $izin, false, 'Tidak ada surat keterangan');

        expect($hasil->status)->toBe(StatusIzin::Ditolak)
            ->and($hasil->persetujuan->first()->catatan)->toBe('Tidak ada surat keterangan')
            ->and(AuditLog::query()->where('aksi', 'izin.tolak')->first()->alasan)->toBe('Tidak ada surat keterangan');
    });

    it('izin sakit dan izin hanya dapat diputuskan wali kelas siswa itu', function () {
        $izin = ($this->ajukan)();

        foreach ([$this->d['userBudi'], $this->d['userWakaKes'], $this->d['userPiket'], akun(Peran::KepalaSekolah), akun(Peran::AdminTu), $this->d['userOrtuAni'], $this->d['userAni']] as $user) {
            expect(fn () => app(PutuskanIzin::class)->harian($user, $izin, true))->toThrow(AuthorizationException::class);
        }
        expect($izin->refresh()->status)->toBe(StatusIzin::Diajukan);
    });

    it('wali kelas dari kelas lain tidak dapat memutuskan', function () {
        $waliLain = Guru::query()->create(['nama' => 'Wali X E-2', 'nik' => '900']);
        WaliKelas::query()->create(['guru_id' => $waliLain->id, 'kelas_id' => $this->d['k2']->id, 'tahun_ajaran_id' => $this->d['ta']->id]);

        expect(fn () => app(PutuskanIzin::class)->harian(akun(Peran::WaliKelas, $waliLain), ($this->ajukan)(), true))->toThrow(AuthorizationException::class);
    });

    it('dispensasi sekolah hanya diputuskan Waka Kesiswaan, bukan wali kelas', function () {
        $izin = ($this->ajukan)(JenisIzin::Dispensasi, SENIN_UJI, SENIN_UJI, 'Mewakili sekolah lomba');

        expect(fn () => app(PutuskanIzin::class)->harian($this->d['userSiti'], $izin, true))->toThrow(AuthorizationException::class);

        $hasil = app(PutuskanIzin::class)->harian($this->d['userWakaKes'], $izin, true);

        expect($hasil->status)->toBe(StatusIzin::Disetujui)
            ->and($hasil->persetujuan->first()->peran_penyetuju->value)->toBe('waka_kesiswaan');
    });

    it('waka bidang lain tidak dapat menyetujui dispensasi', function () {
        $guruKur = Guru::query()->create(['nama' => 'Waka Kur', 'nik' => '802']);
        $userKur = akun(Peran::Waka, $guruKur);
        PenugasanWaka::query()->create(['guru_id' => $guruKur->id, 'bidang_id' => BidangWaka::query()->where('nama', 'Kurikulum')->value('id'), 'tahun_ajaran_id' => $this->d['ta']->id]);

        expect(fn () => app(PutuskanIzin::class)->harian($userKur, ($this->ajukan)(JenisIzin::Dispensasi), true))->toThrow(AuthorizationException::class);
    });

    it('pengajuan yang sudah diputuskan tidak dapat diputuskan lagi', function () {
        $izin = ($this->ajukan)();
        app(PutuskanIzin::class)->harian($this->d['userSiti'], $izin, true);

        expect(fn () => app(PutuskanIzin::class)->harian($this->d['userSiti'], $izin->refresh(), false, 'berubah pikiran'))
            ->toThrow(ValidationException::class, 'sudah disetujui');
    });

    it('pengajuan yang dibatalkan tidak dapat diputuskan', function () {
        $izin = ($this->ajukan)();
        app(BatalkanIzin::class)->jalankan($this->d['userOrtuAni'], $izin);

        expect(fn () => app(PutuskanIzin::class)->harian($this->d['userSiti'], $izin->refresh(), true))->toThrow(ValidationException::class, 'sudah dibatalkan');
    });
});

describe('pembatalan', function () {
    it('pemohon membatalkan pengajuan yang masih diajukan', function () {
        $izin = ($this->ajukan)();

        expect(app(BatalkanIzin::class)->jalankan($this->d['userOrtuAni'], $izin)->status)->toBe(StatusIzin::Dibatalkan)
            ->and(AuditLog::query()->where('aksi', 'izin.batal')->exists())->toBeTrue();
    });

    it('tidak dapat dibatalkan setelah diputuskan atau oleh orang lain', function () {
        $izin = ($this->ajukan)();

        expect(fn () => app(BatalkanIzin::class)->jalankan($this->d['userOrtuBudi'], $izin))->toThrow(AuthorizationException::class)
            ->and(fn () => app(BatalkanIzin::class)->jalankan($this->d['userSiti'], $izin))->toThrow(AuthorizationException::class);

        app(PutuskanIzin::class)->harian($this->d['userSiti'], $izin, true);
        expect(fn () => app(BatalkanIzin::class)->jalankan($this->d['userOrtuAni'], $izin->refresh()))->toThrow(AuthorizationException::class);
    });
});

describe('pengisian otomatis presensi', function () {
    it('siswa berizin terisi otomatis dan ditandai saat guru membuka presensi', function () {
        app(PutuskanIzin::class)->harian($this->d['userSiti'], ($this->ajukan)(JenisIzin::Sakit), true);
        $ani = $this->d['siswa']['Ani']->id;

        $t = Livewire::actingAs($this->d['userBudi'])->test(IsiSesi::class, ['sesi' => $this->d['sesi']->fresh()]);

        expect($t->get("status.{$ani}"))->toBe('sakit')
            ->and($t->get('dariIzin'))->toHaveKey($ani);
        $t->assertSee('Izin disetujui');
    });

    it('menyimpan presensi menautkan baris ke izin selama status tidak diubah guru', function () {
        $izin = app(PutuskanIzin::class)->harian($this->d['userSiti'], ($this->ajukan)(JenisIzin::Izin), true);
        $ani = $this->d['siswa']['Ani']->id;

        app(SimpanSesiGuru::class)->jalankan($this->d['sesi'], $this->d['userBudi'], [], []);
        $baris = Presensi::query()->where('siswa_id', $ani)->first();
        expect($baris->status)->toBe(StatusPresensi::Izin)->and($baris->dari_izin_id)->toBe($izin->id);

        // Guru menimpa menjadi hadir: tidak lagi tertaut ke izin.
        app(SimpanSesiGuru::class)->jalankan($this->d['sesi'], $this->d['userBudi'], [$ani => ['status' => 'hadir']], []);
        expect(Presensi::query()->where('siswa_id', $ani)->first()->dari_izin_id)->toBeNull();
    });

    it('dispensasi terisi sebagai status izin', function () {
        app(PutuskanIzin::class)->harian($this->d['userWakaKes'], ($this->ajukan)(JenisIzin::Dispensasi), true);

        app(SimpanSesiGuru::class)->jalankan($this->d['sesi'], $this->d['userBudi'], [], []);

        expect(Presensi::query()->where('siswa_id', $this->d['siswa']['Ani']->id)->first()->status)->toBe(StatusPresensi::Izin);
    });

    it('semua sesi pada rentang tanggal terisi, di luar rentang tidak', function () {
        app(PutuskanIzin::class)->harian($this->d['userSiti'], ($this->ajukan)(JenisIzin::Sakit, '2026-12-07', '2026-12-08'), true);

        $selasa = SesiPembelajaran::query()->create([
            'jadwal_pelajaran_id' => JadwalPelajaran::query()->create([
                'kelas_id' => $this->d['k1']->id, 'mata_pelajaran_id' => $this->d['mtk']->id, 'guru_id' => $this->d['budi']->id,
                'hari' => 2, 'jam_pelajaran_id' => $this->d['jam'][1]->id,
            ])->id,
            'kelas_id' => $this->d['k1']->id, 'tanggal' => '2026-12-08', 'guru_id_aktual' => $this->d['budi']->id, 'status' => 'belum',
        ]);
        $rabu = SesiPembelajaran::query()->create([
            'jadwal_pelajaran_id' => JadwalPelajaran::query()->create([
                'kelas_id' => $this->d['k1']->id, 'mata_pelajaran_id' => $this->d['mtk']->id, 'guru_id' => $this->d['budi']->id,
                'hari' => 3, 'jam_pelajaran_id' => $this->d['jam'][1]->id,
            ])->id,
            'kelas_id' => $this->d['k1']->id, 'tanggal' => '2026-12-09', 'guru_id_aktual' => $this->d['budi']->id, 'status' => 'belum',
        ]);
        $ani = $this->d['siswa']['Ani']->id;

        $lihat = fn (SesiPembelajaran $s) => Livewire::actingAs($this->d['userBudi'])->test(IsiSesi::class, ['sesi' => $s->fresh()])->get("status.{$ani}");

        expect($lihat($this->d['sesi']))->toBe('sakit')
            ->and($lihat($selasa))->toBe('sakit')
            ->and($lihat($rabu))->toBe('hadir');
    });

    it('izin susulan mengubah alpa yang sudah terisi menjadi status izin dan mencatat audit', function () {
        $ani = $this->d['siswa']['Ani']->id;
        $citra = $this->d['siswa']['Citra']->id;
        app(SimpanSesiGuru::class)->jalankan($this->d['sesi'], $this->d['userBudi'], [$ani => ['status' => 'alpa'], $citra => ['status' => 'alpa']], []);

        $izin = app(PutuskanIzin::class)->harian($this->d['userSiti'], ($this->ajukan)(JenisIzin::Sakit), true);

        $baris = Presensi::query()->where('siswa_id', $ani)->first();
        expect($baris->status)->toBe(StatusPresensi::Sakit)
            ->and($baris->dari_izin_id)->toBe($izin->id)
            ->and(Presensi::query()->where('siswa_id', $citra)->first()->status)->toBe(StatusPresensi::Alpa) // siswa lain tidak berubah
            ->and(AuditLog::query()->where('aksi', 'presensi.dari_izin')->first()->nilai_baru['jumlah'])->toBe(1);
    });

    it('izin yang disetujui tidak mengubah presensi hadir atau terlambat', function () {
        $ani = $this->d['siswa']['Ani']->id;
        app(SimpanSesiGuru::class)->jalankan($this->d['sesi'], $this->d['userBudi'], [$ani => ['status' => 'terlambat']], []);

        app(PutuskanIzin::class)->harian($this->d['userSiti'], ($this->ajukan)(JenisIzin::Sakit), true);

        expect(Presensi::query()->where('siswa_id', $ani)->first()->status)->toBe(StatusPresensi::Terlambat);
    });

    it('izin yang ditolak atau masih diajukan tidak memengaruhi presensi', function () {
        $izin = ($this->ajukan)(JenisIzin::Sakit);
        app(SimpanSesiGuru::class)->jalankan($this->d['sesi'], $this->d['userBudi'], [], []);
        expect(Presensi::query()->where('siswa_id', $this->d['siswa']['Ani']->id)->first()->status)->toBe(StatusPresensi::Hadir);

        app(PutuskanIzin::class)->harian($this->d['userSiti'], $izin, false, 'Tidak lengkap');
        expect(Presensi::query()->where('siswa_id', $this->d['siswa']['Ani']->id)->first()->status)->toBe(StatusPresensi::Hadir);
    });
});

describe('akses melihat pengajuan', function () {
    it('pemilik, wali kelas, dan yang berhak melihat semua presensi dapat melihat; orang lain tidak', function () {
        $izin = ($this->ajukan)();

        expect($this->d['userOrtuAni']->can('lihat', $izin))->toBeTrue()
            ->and($this->d['userAni']->can('lihat', $izin))->toBeTrue()
            ->and($this->d['userSiti']->can('lihat', $izin))->toBeTrue()
            ->and(akun(Peran::KepalaSekolah)->can('lihat', $izin))->toBeTrue()
            ->and($this->d['userOrtuBudi']->can('lihat', $izin))->toBeFalse()
            ->and($this->d['userBudiSiswa']->can('lihat', $izin))->toBeFalse()
            ->and($this->d['userDewi']->can('lihat', $izin))->toBeFalse();
    });
});
