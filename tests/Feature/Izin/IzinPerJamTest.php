<?php

use App\Actions\Izin\AjukanIzinPerJam;
use App\Actions\Izin\BatalkanIzin;
use App\Actions\Izin\PutuskanIzin;
use App\Actions\Presensi\SimpanSesiGuru;
use App\Actions\Sesi\BentukSesiHarian;
use App\Actions\Sesi\TugaskanGuruPengganti;
use App\Enums\Peran;
use App\Enums\StatusIzin;
use App\Enums\StatusPresensi;
use App\Models\Guru;
use App\Models\HariLibur;
use App\Models\JadwalPelajaran;
use App\Models\JadwalPiket;
use App\Models\PengajuanIzin;
use App\Models\PengajuanIzinJam;
use App\Models\PiketPengganti;
use App\Models\Presensi;
use App\Models\SesiPembelajaran;
use App\Services\Izin\IzinPresensiService;
use App\Services\Presensi\RosterSesi;
use Database\Seeders\PeranDanIzinSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

require_once __DIR__.'/DasarIzin.php';

beforeEach(function () {
    $this->seed(PeranDanIzinSeeder::class);
    $this->d = siapkanIzin();
    $this->ajukan = fn (?array $jadwal = null, string $tanggal = SENIN_UJI, string $alasan = 'Mengikuti latihan lomba', $user = null, $siswa = null) => app(AjukanIzinPerJam::class)->jalankan(
        $user ?? $this->d['userAni'], $siswa ?? $this->d['siswa']['Ani'], $tanggal,
        $jadwal ?? [$this->d['jadwal']->id, $this->d['jadwal2']->id], $alasan,
    );
    $this->putus = app(PutuskanIzin::class);
    $this->jamBaris = fn (PengajuanIzin $izin, $jadwal) => $izin->jam()->where('jadwal_pelajaran_id', $jadwal->id)->firstOrFail();
});

afterEach(fn () => Carbon::setTestNow());

describe('pengajuan oleh siswa', function () {
    it('siswa mengajukan beberapa jam pada satu tanggal', function () {
        $izin = ($this->ajukan)();

        expect($izin->status)->toBe(StatusIzin::Diajukan)
            ->and($izin->jenis->value)->toBe('per_jam')
            ->and($izin->jam)->toHaveCount(2)
            ->and($izin->jam->pluck('status')->unique()->all())->toBe(['menunggu'])
            ->and($izin->jam->pluck('guru_pengajar_id')->sort()->values()->all())->toBe(collect([$this->d['budi']->id, $this->d['dewi']->id])->sort()->values()->all())
            ->and($izin->jam->every(fn ($j) => $j->sesi_id !== null))->toBeTrue(); // sesi sudah terbentuk
    });

    it('menautkan guru pengajar dari jadwal bila sesi belum terbentuk', function () {
        $izin = ($this->ajukan)([$this->d['jadwal3']->id]);

        expect($izin->jam->first()->guru_pengajar_id)->toBe($this->d['siti']->id)
            ->and($izin->jam->first()->sesi_id)->toBeNull();
    });

    it('menolak pengguna yang bukan siswa itu sendiri', function () {
        foreach ([$this->d['userOrtuAni'], $this->d['userBudiSiswa'], $this->d['userBudi']] as $user) {
            expect(fn () => ($this->ajukan)(null, SENIN_UJI, 'x', $user))->toThrow(AuthorizationException::class);
        }
    });

    it('memvalidasi alasan, tanggal, dan pilihan jam', function () {
        expect(fn () => ($this->ajukan)(null, SENIN_UJI, ' '))->toThrow(ValidationException::class, 'Alasan wajib')
            ->and(fn () => ($this->ajukan)([]))->toThrow(ValidationException::class, 'minimal satu jam')
            ->and(fn () => ($this->ajukan)(null, '2026-12-06'))->toThrow(ValidationException::class, 'Tanggal harus')
            ->and(fn () => ($this->ajukan)(null, '2026-12-15'))->toThrow(ValidationException::class, 'Tanggal harus'); // > 7 hari
    });

    it('menolak tanggal hari libur', function () {
        HariLibur::query()->create(['tanggal' => '2026-12-14']);

        expect(fn () => ($this->ajukan)(null, '2026-12-14'))->toThrow(ValidationException::class, 'hari libur');
    });

    it('menolak jam yang bukan jadwal kelas siswa pada hari itu atau jam istirahat', function () {
        $kelasLain = JadwalPelajaran::query()->create([
            'kelas_id' => $this->d['k2']->id, 'mata_pelajaran_id' => $this->d['bio']->id, 'guru_id' => $this->d['dewi']->id,
            'hari' => 1, 'jam_pelajaran_id' => $this->d['jam'][3]->id,
        ]);
        $selasa = JadwalPelajaran::query()->create([
            'kelas_id' => $this->d['k1']->id, 'mata_pelajaran_id' => $this->d['mtk']->id, 'guru_id' => $this->d['budi']->id,
            'hari' => 2, 'jam_pelajaran_id' => $this->d['jam'][2]->id,
        ]);

        expect(fn () => ($this->ajukan)([$kelasLain->id]))->toThrow(ValidationException::class, 'tidak ada pada jadwal kelas Anda')
            ->and(fn () => ($this->ajukan)([$selasa->id]))->toThrow(ValidationException::class, 'tidak ada pada jadwal kelas Anda') // hari Senin
            ->and(fn () => ($this->ajukan)([999999]))->toThrow(ValidationException::class);
    });

    it('menolak jam yang sudah pernah diajukan, tetapi mengizinkan setelah ditolak', function () {
        $izin = ($this->ajukan)([$this->d['jadwal']->id]);

        expect(fn () => ($this->ajukan)([$this->d['jadwal']->id]))->toThrow(ValidationException::class, 'sudah pernah diajukan');

        // Jam lain pada tanggal yang sama tetap boleh.
        expect(($this->ajukan)([$this->d['jadwal2']->id])->exists)->toBeTrue();

        // Guru menolak jam itu: jam tersebut dapat diajukan ulang.
        $this->putus->jam($this->d['userBudi'], ($this->jamBaris)($izin, $this->d['jadwal']), false, 'Ada ulangan');
        expect(($this->ajukan)([$this->d['jadwal']->id])->exists)->toBeTrue();
    });

    it('siswa tanpa penempatan kelas tidak dapat mengajukan', function () {
        $this->d['siswa']['Ani']->rombel()->delete();

        expect(fn () => ($this->ajukan)())->toThrow(ValidationException::class, 'tidak ada pada jadwal kelas Anda');
    });
});

describe('persetujuan berjenjang', function () {
    it('status disetujui hanya jika guru tiap jam dan guru piket semuanya menyetujui', function () {
        $izin = ($this->ajukan)();

        $this->putus->jam($this->d['userBudi'], ($this->jamBaris)($izin, $this->d['jadwal']), true);
        expect($izin->refresh()->status)->toBe(StatusIzin::Diajukan);

        $this->putus->jam($this->d['userDewi'], ($this->jamBaris)($izin, $this->d['jadwal2']), true);
        expect($izin->refresh()->status)->toBe(StatusIzin::Diajukan); // belum ada persetujuan piket

        $hasil = $this->putus->piket($this->d['userPiket'], $izin, true);

        expect($hasil->status)->toBe(StatusIzin::Disetujui)
            ->and($hasil->jam()->pluck('status')->unique()->all())->toBe(['disetujui'])
            ->and($hasil->persetujuan)->toHaveCount(3);
    });

    it('satu persetujuan piket mencakup semua jam pada pengajuan', function () {
        $izin = ($this->ajukan)();
        $this->putus->piket($this->d['userPiket'], $izin, true);

        expect($izin->persetujuan()->where('peran_penyetuju', 'guru_piket')->count())->toBe(1)
            ->and(fn () => $this->putus->piket($this->d['userPiket'], $izin->refresh(), true))->toThrow(ValidationException::class, 'sudah diputuskan');
    });

    it('urutan persetujuan bebas: piket dahulu lalu guru', function () {
        $izin = ($this->ajukan)([$this->d['jadwal']->id]);

        $this->putus->piket($this->d['userPiket'], $izin, true);
        expect($izin->refresh()->status)->toBe(StatusIzin::Diajukan);

        expect($this->putus->jam($this->d['userBudi'], ($this->jamBaris)($izin, $this->d['jadwal']), true)->status)->toBe(StatusIzin::Disetujui);
    });

    it('penolakan guru membatalkan jam itu saja; jam lain tetap berjalan', function () {
        $izin = ($this->ajukan)();

        $this->putus->jam($this->d['userBudi'], ($this->jamBaris)($izin, $this->d['jadwal']), false, 'Ada ulangan harian');
        $this->putus->jam($this->d['userDewi'], ($this->jamBaris)($izin, $this->d['jadwal2']), true);
        $hasil = $this->putus->piket($this->d['userPiket'], $izin, true);

        $status = $hasil->jam()->get()->mapWithKeys(fn ($j) => [$j->jadwal_pelajaran_id => $j->status]);
        expect($hasil->status)->toBe(StatusIzin::Disetujui)
            ->and($status[$this->d['jadwal']->id])->toBe('ditolak')
            ->and($status[$this->d['jadwal2']->id])->toBe('disetujui');
    });

    it('semua guru menolak: pengajuan ditolak tanpa menunggu guru piket', function () {
        $izin = ($this->ajukan)();

        $this->putus->jam($this->d['userBudi'], ($this->jamBaris)($izin, $this->d['jadwal']), false, 'Ulangan');
        expect($izin->refresh()->status)->toBe(StatusIzin::Diajukan);

        $hasil = $this->putus->jam($this->d['userDewi'], ($this->jamBaris)($izin, $this->d['jadwal2']), false, 'Praktikum');

        expect($hasil->status)->toBe(StatusIzin::Ditolak);
    });

    it('penolakan guru piket menolak seluruh pengajuan', function () {
        $izin = ($this->ajukan)();
        $this->putus->jam($this->d['userBudi'], ($this->jamBaris)($izin, $this->d['jadwal']), true);

        $hasil = $this->putus->piket($this->d['userPiket'], $izin, false, 'Alasan tidak jelas');

        expect($hasil->status)->toBe(StatusIzin::Ditolak)
            ->and($hasil->jam()->pluck('status')->unique()->all())->toBe(['ditolak']);
    });

    it('penolakan wajib disertai catatan', function () {
        $izin = ($this->ajukan)();

        expect(fn () => $this->putus->piket($this->d['userPiket'], $izin, false))->toThrow(ValidationException::class, 'Penolakan wajib')
            ->and(fn () => $this->putus->jam($this->d['userBudi'], ($this->jamBaris)($izin, $this->d['jadwal']), false, ''))->toThrow(ValidationException::class, 'Penolakan wajib');
    });

    it('hanya guru pengajar jam itu yang dapat memutuskan jamnya', function () {
        $izin = ($this->ajukan)();
        $jam1 = ($this->jamBaris)($izin, $this->d['jadwal']); // Budi

        foreach ([$this->d['userDewi'], $this->d['userPiket'], $this->d['userSiti'], $this->d['userWakaKes'], akun(Peran::KepalaSekolah), $this->d['userAni'], $this->d['userOrtuAni']] as $user) {
            expect(fn () => $this->putus->jam($user, $jam1, true))->toThrow(AuthorizationException::class);
        }
        expect($jam1->refresh()->status)->toBe('menunggu');
    });

    it('hanya guru piket pada tanggal itu yang dapat memutuskan sebagai piket', function () {
        $izin = ($this->ajukan)();

        foreach ([$this->d['userBudi'], $this->d['userDewi'], $this->d['userSiti'], $this->d['userWakaKes'], $this->d['userAni']] as $user) {
            expect(fn () => $this->putus->piket($user, $izin, true))->toThrow(AuthorizationException::class);
        }
    });

    it('piket pengganti per tanggal menimpa piket tetap', function () {
        PiketPengganti::query()->create(['guru_id' => $this->d['dewi']->id, 'tanggal' => SENIN_UJI]);
        $izin = ($this->ajukan)();

        expect(fn () => $this->putus->piket($this->d['userPiket'], $izin, true))->toThrow(AuthorizationException::class)
            ->and($this->putus->piket($this->d['userDewi'], $izin, true)->persetujuan->first()->peran_penyetuju->value)->toBe('guru_piket');
    });

    it('guru yang juga bertugas piket dapat menyetujui kedua bagian', function () {
        // Budi mengajar jam 1 dan bertugas piket pada tanggal itu.
        JadwalPiket::query()->where('guru_id', $this->d['piket']->id)->delete();
        JadwalPiket::query()->create(['guru_id' => $this->d['budi']->id, 'hari' => 1]);
        $izin = ($this->ajukan)([$this->d['jadwal']->id]);

        $this->putus->jam($this->d['userBudi'], ($this->jamBaris)($izin, $this->d['jadwal']), true);
        $hasil = $this->putus->piket($this->d['userBudi'], $izin, true);

        expect($hasil->status)->toBe(StatusIzin::Disetujui);
    });

    it('guru pengganti pada sesi itu yang memutuskan, bukan guru terjadwal', function () {
        $izin = ($this->ajukan)([$this->d['jadwal']->id]);
        app(TugaskanGuruPengganti::class)->jalankan($this->d['sesi'], $this->d['dewi'], akun(Peran::AdminTu));

        $jam = ($this->jamBaris)($izin, $this->d['jadwal'])->refresh();
        expect($jam->guru_pengajar_id)->toBe($this->d['dewi']->id)
            ->and(fn () => $this->putus->jam($this->d['userBudi'], $jam, true))->toThrow(AuthorizationException::class);

        $this->putus->jam($this->d['userDewi'], $jam, true);
        expect($jam->refresh()->status)->toBe('menunggu'); // menunggu piket
    });

    it('pengajuan yang dibatalkan tidak dapat diputuskan', function () {
        $izin = ($this->ajukan)();
        app(BatalkanIzin::class)->jalankan($this->d['userAni'], $izin);

        expect(fn () => $this->putus->piket($this->d['userPiket'], $izin->refresh(), true))->toThrow(ValidationException::class, 'sudah dibatalkan');
    });
});

describe('pengisian otomatis presensi per jam', function () {
    it('jam yang disetujui terisi izin tidak mengikuti pelajaran; jam lain tidak', function () {
        $izin = ($this->ajukan)([$this->d['jadwal']->id]);
        $this->putus->jam($this->d['userBudi'], ($this->jamBaris)($izin, $this->d['jadwal']), true);
        $this->putus->piket($this->d['userPiket'], $izin, true);
        $ani = $this->d['siswa']['Ani']->id;

        app(SimpanSesiGuru::class)->jalankan($this->d['sesi'], $this->d['userBudi'], [], []);
        app(SimpanSesiGuru::class)->jalankan($this->d['sesi2'], $this->d['userDewi'], [], []);

        expect(Presensi::query()->where('sesi_id', $this->d['sesi']->id)->where('siswa_id', $ani)->first()->status)->toBe(StatusPresensi::IzinTidakIkut)
            ->and(Presensi::query()->where('sesi_id', $this->d['sesi']->id)->where('siswa_id', $ani)->first()->dari_izin_id)->toBe($izin->id)
            ->and(Presensi::query()->where('sesi_id', $this->d['sesi2']->id)->where('siswa_id', $ani)->first()->status)->toBe(StatusPresensi::Hadir);
    });

    it('jam yang ditolak guru tidak terisi', function () {
        $izin = ($this->ajukan)();
        $this->putus->jam($this->d['userBudi'], ($this->jamBaris)($izin, $this->d['jadwal']), false, 'Ulangan');
        $this->putus->jam($this->d['userDewi'], ($this->jamBaris)($izin, $this->d['jadwal2']), true);
        $this->putus->piket($this->d['userPiket'], $izin, true);
        $ani = $this->d['siswa']['Ani']->id;

        app(SimpanSesiGuru::class)->jalankan($this->d['sesi'], $this->d['userBudi'], [], []);
        app(SimpanSesiGuru::class)->jalankan($this->d['sesi2'], $this->d['userDewi'], [], []);

        expect(Presensi::query()->where('sesi_id', $this->d['sesi']->id)->where('siswa_id', $ani)->first()->status)->toBe(StatusPresensi::Hadir)
            ->and(Presensi::query()->where('sesi_id', $this->d['sesi2']->id)->where('siswa_id', $ani)->first()->status)->toBe(StatusPresensi::IzinTidakIkut);
    });

    it('izin yang belum lengkap persetujuannya tidak mengisi presensi', function () {
        $izin = ($this->ajukan)([$this->d['jadwal']->id]);
        $this->putus->jam($this->d['userBudi'], ($this->jamBaris)($izin, $this->d['jadwal']), true); // belum ada piket

        app(SimpanSesiGuru::class)->jalankan($this->d['sesi'], $this->d['userBudi'], [], []);

        expect(Presensi::query()->where('siswa_id', $this->d['siswa']['Ani']->id)->first()->status)->toBe(StatusPresensi::Hadir);
    });

    it('persetujuan yang datang terlambat mengubah alpa pada jam itu menjadi izin tidak mengikuti pelajaran', function () {
        $ani = $this->d['siswa']['Ani']->id;
        app(SimpanSesiGuru::class)->jalankan($this->d['sesi'], $this->d['userBudi'], [$ani => ['status' => 'alpa']], []);

        $izin = ($this->ajukan)([$this->d['jadwal']->id]);
        $this->putus->jam($this->d['userBudi'], ($this->jamBaris)($izin, $this->d['jadwal']), true);
        $this->putus->piket($this->d['userPiket'], $izin, true);

        $baris = Presensi::query()->where('siswa_id', $ani)->first();
        expect($baris->status)->toBe(StatusPresensi::IzinTidakIkut)->and($baris->dari_izin_id)->toBe($izin->id);
    });

    it('sesi yang baru terbentuk setelah izin disetujui tetap terisi dari izin', function () {
        $izin = ($this->ajukan)([$this->d['jadwal3']->id], '2026-12-14'); // Senin depan; sesi belum ada
        $this->d['userSiti']->assignRole(Peran::Guru->value); // Siti wali kelas sekaligus pengajar jam ke-3
        $this->putus->jam($this->d['userSiti'], ($this->jamBaris)($izin, $this->d['jadwal3']), true);
        // Piket Senin 14 Des mengikuti jadwal tetap.
        $this->putus->piket($this->d['userPiket'], $izin, true);

        app(BentukSesiHarian::class)->jalankan('2026-12-14');
        $sesi = SesiPembelajaran::query()->whereDate('tanggal', '2026-12-14')->where('jadwal_pelajaran_id', $this->d['jadwal3']->id)->firstOrFail();
        waktuUji('2026-12-14', '08:00:00');

        $roster = app(RosterSesi::class)->siswa($sesi)->pluck('id')->all();
        $awal = app(IzinPresensiService::class)->statusAwal($sesi, $roster);

        expect($awal[$this->d['siswa']['Ani']->id]['status'])->toBe(StatusPresensi::IzinTidakIkut);
    });
});

it('guru yang bukan pengajar jam itu tidak dapat melihat pengajuan; pengajarnya dan piket dapat', function () {
    $izin = ($this->ajukan)([$this->d['jadwal']->id]);

    expect($this->d['userBudi']->can('lihat', $izin))->toBeTrue()
        ->and($this->d['userPiket']->can('lihat', $izin))->toBeTrue()
        ->and($this->d['userAni']->can('lihat', $izin))->toBeTrue()
        ->and($this->d['userDewi']->can('lihat', $izin))->toBeFalse()
        ->and($this->d['userOrtuBudi']->can('lihat', $izin))->toBeFalse();
});

it('model baris jam menyimpan relasi lengkap', function () {
    $izin = ($this->ajukan)([$this->d['jadwal']->id]);
    $jam = $izin->jam->first();

    expect($jam->pengajuan->id)->toBe($izin->id)
        ->and($jam->jadwal->id)->toBe($this->d['jadwal']->id)
        ->and($jam->jamPelajaran->urutan)->toBe(1)
        ->and($jam->guruPengajar->nama)->toBe('Budi Santoso')
        ->and(PengajuanIzinJam::query()->count())->toBe(1)
        ->and(Guru::query()->count())->toBeGreaterThan(3);
});
