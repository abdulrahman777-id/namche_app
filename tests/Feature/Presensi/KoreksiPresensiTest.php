<?php

use App\Actions\Presensi\KoreksiPresensi;
use App\Actions\Presensi\SimpanSesiGuru;
use App\Enums\Peran;
use App\Enums\StatusPresensi;
use App\Models\AuditLog;
use App\Models\Guru;
use App\Models\Presensi;
use App\Models\SesiPembelajaran;
use App\Models\Siswa;
use App\Models\WaliKelas;
use Database\Seeders\PeranDanIzinSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

require_once __DIR__.'/DasarPresensi.php';

beforeEach(function () {
    $this->seed(PeranDanIzinSeeder::class);
    $this->d = siapkanPresensi();
    app(SimpanSesiGuru::class)->jalankan($this->d['sesi'], $this->d['userBudi'], [
        $this->d['siswa']['Budi']->id => ['status' => 'alpa'],
    ], ['materi' => 'Bab 1', 'kemajuan_kelas' => 'Bab 1'], true);
    $this->koreksi = fn (string $status = 'sakit', string $alasan = 'Surat dokter menyusul', $user = null, $siswa = null, ?string $ket = null) => app(KoreksiPresensi::class)
        ->jalankan($this->d['sesi'], $siswa ?? $this->d['siswa']['Budi'], StatusPresensi::from($status), $alasan, $user ?? $this->d['userSiti'], $ket);
});

afterEach(fn () => Carbon::setTestNow());

it('wali kelas mengoreksi presensi kelasnya setelah batas guru lewat, tercatat di audit log', function () {
    waktuUji('2026-12-15', '10:00:00'); // jauh setelah H+1

    $hasil = ($this->koreksi)('sakit', 'Surat dokter menyusul', null, null, 'Demam tinggi');

    $log = AuditLog::query()->where('aksi', 'presensi.koreksi')->latest('id')->first();
    expect($hasil->status)->toBe(StatusPresensi::Sakit)
        ->and($hasil->diubah_oleh)->toBe($this->d['userSiti']->id)
        ->and($log->user_id)->toBe($this->d['userSiti']->id)
        ->and($log->nilai_lama['status'])->toBe('alpa')
        ->and($log->nilai_lama['siswa'])->toBe('Budi')
        ->and($log->nilai_baru['status'])->toBe('sakit')
        ->and($log->alasan)->toBe('Surat dokter menyusul')
        ->and($log->objek_tipe)->toBe(Presensi::class);
});

it('alasan koreksi wajib diisi', function () {
    expect(fn () => ($this->koreksi)('sakit', '   '))->toThrow(ValidationException::class, 'Alasan koreksi wajib');

    expect(Presensi::query()->where('siswa_id', $this->d['siswa']['Budi']->id)->value('status'))->toBe(StatusPresensi::Alpa)
        ->and(AuditLog::query()->where('aksi', 'presensi.koreksi')->count())->toBe(0);
});

it('hanya wali kelas dari kelas itu atau super admin yang boleh mengoreksi', function () {
    $waliLain = Guru::query()->create(['nama' => 'Wali Lain', 'nik' => '77']);
    WaliKelas::query()->create(['guru_id' => $waliLain->id, 'kelas_id' => $this->d['k2']->id, 'tahun_ajaran_id' => $this->d['ta']->id]);

    expect(fn () => ($this->koreksi)('sakit', 'x', akun(Peran::WaliKelas, $waliLain)))->toThrow(AuthorizationException::class) // wali kelas lain
        ->and(fn () => ($this->koreksi)('sakit', 'x', $this->d['userBudi']))->toThrow(AuthorizationException::class) // guru pengajar
        ->and(fn () => ($this->koreksi)('sakit', 'x', akun(Peran::KepalaSekolah)))->toThrow(AuthorizationException::class)
        ->and(fn () => ($this->koreksi)('sakit', 'x', akun(Peran::AdminTu)))->toThrow(AuthorizationException::class);

    expect(($this->koreksi)('izin', 'Koreksi pusat', akun(Peran::SuperAdmin))->status)->toBe(StatusPresensi::Izin);
});

it('tidak mengubah apa pun dan tidak mencatat audit bila nilainya sama', function () {
    expect(($this->koreksi)('alpa'))->toBeNull()
        ->and(AuditLog::query()->where('aksi', 'presensi.koreksi')->count())->toBe(0);
});

it('mengoreksi siswa yang belum punya presensi membuat barisnya', function () {
    $sesi2 = SesiPembelajaran::query()->create([
        'jadwal_pelajaran_id' => $this->d['jadwal']->id, 'kelas_id' => $this->d['k1']->id, 'tanggal' => '2026-12-14',
        'guru_id_aktual' => $this->d['budi']->id, 'status' => 'belum',
    ]);

    $hasil = app(KoreksiPresensi::class)->jalankan($sesi2, $this->d['siswa']['Ani'], StatusPresensi::Izin, 'Izin dari orang tua', $this->d['userSiti']);

    expect($hasil->status)->toBe(StatusPresensi::Izin)
        ->and(AuditLog::query()->where('aksi', 'presensi.koreksi')->latest('id')->first()->nilai_lama['status'])->toBeNull();
});

it('menolak siswa yang bukan anggota kelas', function () {
    $asing = Siswa::query()->create(['nama' => 'Asing', 'nisn' => '5555555555']);

    expect(fn () => ($this->koreksi)('sakit', 'x', null, $asing))->toThrow(ValidationException::class, 'bukan anggota kelas');
});

it('status hadir menghapus keterangan', function () {
    ($this->koreksi)('sakit', 'a', null, null, 'Demam');
    $hasil = ($this->koreksi)('hadir', 'Ternyata masuk');

    expect($hasil->status)->toBe(StatusPresensi::Hadir)->and($hasil->keterangan)->toBeNull();
});

it('guru pengajar tidak dapat mengoreksi setelah batas, hanya wali kelas', function () {
    waktuUji('2026-12-15', '10:00:00');

    expect(fn () => app(SimpanSesiGuru::class)->jalankan($this->d['sesi'], $this->d['userBudi'], [$this->d['siswa']['Budi']->id => ['status' => 'hadir']], []))
        ->toThrow(ValidationException::class);

    expect(($this->koreksi)('hadir', 'Koreksi wali kelas'))->not->toBeNull();
});
