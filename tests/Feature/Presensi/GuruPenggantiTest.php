<?php

use App\Actions\Presensi\SimpanSesiGuru;
use App\Actions\Sesi\TugaskanGuruPengganti;
use App\Enums\Peran;
use App\Exceptions\BentrokJadwal;
use App\Models\AuditLog;
use App\Models\BidangWaka;
use App\Models\JadwalPelajaran;
use App\Models\PenugasanWaka;
use App\Models\SesiPembelajaran;
use Database\Seeders\PeranDanIzinSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;

require_once __DIR__.'/DasarPresensi.php';

beforeEach(function () {
    $this->seed(PeranDanIzinSeeder::class);
    $this->d = siapkanPresensi();
    $this->tugaskan = fn ($guru, $user) => app(TugaskanGuruPengganti::class)->jalankan($this->d['sesi'], $guru, $user);
});

afterEach(fn () => Carbon::setTestNow());

it('admin TU menugaskan guru pengganti; guru terjadwal tetap tercatat terpisah', function () {
    $tu = akun(Peran::AdminTu);

    $sesi = ($this->tugaskan)($this->d['dewi'], $tu);

    expect($sesi->guru_id_aktual)->toBe($this->d['dewi']->id)
        ->and($sesi->jadwal->guru_id)->toBe($this->d['budi']->id)
        ->and($sesi->adaGuruPengganti())->toBeTrue()
        ->and($sesi->diganti_oleh)->toBe($tu->id)
        ->and(AuditLog::query()->where('aksi', 'sesi.guru_pengganti')->exists())->toBeTrue();
});

it('guru pengganti dapat mengisi sesi dan guru terjadwal tidak lagi dapat', function () {
    ($this->tugaskan)($this->d['dewi'], akun(Peran::AdminTu));
    $sesi = $this->d['sesi']->refresh();

    expect(app(SimpanSesiGuru::class)->jalankan($sesi, $this->d['userDewi'], [], ['materi' => 'Menggantikan Pak Budi'])->status)->toBe(SesiPembelajaran::TERISI);

    expect(fn () => app(SimpanSesiGuru::class)->jalankan($sesi, $this->d['userBudi'], [], []))->toThrow(AuthorizationException::class);
});

it('waka Kurikulum boleh menugaskan pengganti, waka Kesiswaan tidak', function () {
    $kur = akun(Peran::Waka, $this->d['dewi']);
    PenugasanWaka::query()->create(['guru_id' => $this->d['dewi']->id, 'bidang_id' => BidangWaka::query()->where('nama', 'Kurikulum')->value('id'), 'tahun_ajaran_id' => $this->d['ta']->id]);

    $kes = akun(Peran::Waka, $this->d['siti']);
    PenugasanWaka::query()->create(['guru_id' => $this->d['siti']->id, 'bidang_id' => BidangWaka::query()->where('nama', 'Kesiswaan')->value('id'), 'tahun_ajaran_id' => $this->d['ta']->id]);

    expect(fn () => ($this->tugaskan)($this->d['siti'], $kes))->toThrow(AuthorizationException::class);

    // Waka Kurikulum (Dewi) menugaskan guru lain (Siti) karena dirinya bukan guru yang akan menggantikan.
    expect(($this->tugaskan)($this->d['siti'], $kur)->guru_id_aktual)->toBe($this->d['siti']->id);
});

it('guru biasa, wali kelas, dan kepala sekolah tidak boleh menugaskan pengganti', function () {
    foreach ([$this->d['userBudi'], $this->d['userSiti'], akun(Peran::KepalaSekolah)] as $user) {
        expect(fn () => ($this->tugaskan)($this->d['dewi'], $user))->toThrow(AuthorizationException::class);
    }

    expect($this->d['sesi']->refresh()->guru_id_aktual)->toBe($this->d['budi']->id);
});

it('menolak pengganti yang sudah mengajar kelas lain pada jam yang sama', function () {
    $jadwal2 = JadwalPelajaran::query()->create([
        'kelas_id' => $this->d['k2']->id, 'mata_pelajaran_id' => $this->d['bio']->id, 'guru_id' => $this->d['dewi']->id,
        'hari' => 1, 'jam_pelajaran_id' => $this->d['jam'][1]->id,
    ]);
    SesiPembelajaran::query()->create([
        'jadwal_pelajaran_id' => $jadwal2->id, 'kelas_id' => $this->d['k2']->id, 'tanggal' => SENIN_UJI,
        'guru_id_aktual' => $this->d['dewi']->id, 'status' => 'belum',
    ]);

    expect(fn () => ($this->tugaskan)($this->d['dewi'], akun(Peran::AdminTu)))->toThrow(BentrokJadwal::class, 'sudah mengajar di kelas X E-2');
});

it('sesi yang sudah ditutup tidak dapat diganti gurunya', function () {
    $this->d['sesi']->update(['status' => SesiPembelajaran::SELESAI]);

    expect(fn () => ($this->tugaskan)($this->d['dewi'], akun(Peran::AdminTu)))->toThrow(BentrokJadwal::class, 'sudah ditutup');
});

it('memilih kembali guru terjadwal membatalkan penggantian', function () {
    $tu = akun(Peran::AdminTu);
    ($this->tugaskan)($this->d['dewi'], $tu);

    $sesi = ($this->tugaskan)($this->d['budi'], $tu);

    expect($sesi->guru_id_aktual)->toBe($this->d['budi']->id)
        ->and($sesi->adaGuruPengganti())->toBeFalse()
        ->and($sesi->diganti_oleh)->toBeNull();
});

it('melihat presensi: guru aktual, wali kelas kelasnya, dan yang berhak melihat semua', function () {
    $sesi = $this->d['sesi'];

    expect($this->d['userBudi']->can('lihat', $sesi))->toBeTrue()
        ->and($this->d['userSiti']->can('lihat', $sesi))->toBeTrue()
        ->and(akun(Peran::KepalaSekolah)->can('lihat', $sesi))->toBeTrue()
        ->and($this->d['userDewi']->can('lihat', $sesi))->toBeFalse()
        ->and(akun(Peran::Siswa)->can('lihat', $sesi))->toBeFalse();
});
