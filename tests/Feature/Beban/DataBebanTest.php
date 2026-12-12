<?php

use App\Actions\Presensi\SimpanSesiGuru;
use App\Enums\Peran;
use App\Models\Guru;
use App\Models\SesiPembelajaran;
use App\Models\Siswa;
use App\Models\User;
use App\Services\Beban\PembuatDataBeban;
use Database\Seeders\PeranDanIzinSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

require_once __DIR__.'/../Izin/DasarIzin.php';

beforeEach(function () {
    $this->seed(PeranDanIzinSeeder::class);
    waktuUji(); // Senin 7 Des 2026 08:00
    siapkanJadwal(); // TA aktif + jam 1–3 dari dunia uji
    $this->pembuat = app(PembuatDataBeban::class);
});

afterEach(fn () => Carbon::setTestNow());

it('membuat data uji yang konsisten dan dapat diperiksa jumlahnya', function () {
    $hasil = $this->pembuat->buat(['siswa' => 30, 'guru' => 6, 'kelas' => 3, 'jam' => 3, 'hari' => 4]);

    expect($hasil)->toMatchArray(['siswa' => 30, 'guru' => 6, 'kelas' => 3, 'jam' => 3, 'jadwal' => 45, 'hari_riwayat' => 4])
        ->and($hasil['baris_presensi'])->toBe(30 * 3 * 4 * 1) // tiap siswa: 3 jam × 4 hari
        ->and($hasil['sesi_hari_ini'])->toBe(9) // 3 kelas × 3 jam hari ini (Senin)
        ->and(DB::table('users')->where('username', 'like', 'beban%')->count())->toBe(37)
        ->and(DB::table('rombel')->count())->toBe(30);
});

it('jadwal tidak bentrok: tiap guru satu kelas per slot', function () {
    $this->pembuat->buat(['siswa' => 20, 'guru' => 6, 'kelas' => 6, 'jam' => 3, 'hari' => 0]);

    $bentrok = DB::table('jadwal_pelajaran')->select('guru_id', 'hari', 'jam_pelajaran_id')->groupBy('guru_id', 'hari', 'jam_pelajaran_id')->havingRaw('count(*) > 1')->count();
    expect($bentrok)->toBe(0)->and(DB::table('jadwal_pelajaran')->count())->toBe(6 * 5 * 3);
});

it('akun uji dapat masuk dengan password yang ditentukan dan berperan guru atau siswa', function () {
    $this->pembuat->buat(['siswa' => 5, 'guru' => 2, 'kelas' => 2, 'jam' => 2, 'hari' => 0, 'password' => 'Rahasia#123']);

    $siswa = User::query()->where('username', 'bebansiswa1')->first();
    $guru = User::query()->where('username', 'bebanguru1')->first();

    expect(Hash::check('Rahasia#123', $siswa->password))->toBeTrue()
        ->and($siswa->hasRole(Peran::Siswa->value))->toBeTrue()->and($guru->hasRole(Peran::Guru->value))->toBeTrue()
        ->and($siswa->must_change_password)->toBeFalse();
});

it('guru uji dapat mengisi sesi hari ini yang dibentuk dari jadwal', function () {
    $this->pembuat->buat(['siswa' => 12, 'guru' => 3, 'kelas' => 3, 'jam' => 2, 'hari' => 0]);
    $guru = User::query()->where('username', 'bebanguru1')->first();
    $sesi = SesiPembelajaran::query()->whereDate('tanggal', today())->where('guru_id_aktual', $guru->guru->id)->first();

    $diisi = app(SimpanSesiGuru::class)->jalankan($sesi, $guru, [], ['materi' => 'Uji', 'kemajuan_kelas' => 'Uji'], true);

    expect($diisi->status)->toBe('selesai');
});

it('menolak dibuat dua kali dan menolak di produksi', function () {
    $this->pembuat->buat(['siswa' => 4, 'guru' => 2, 'kelas' => 2, 'jam' => 1, 'hari' => 0]);
    expect(fn () => $this->pembuat->buat(['siswa' => 4, 'guru' => 2, 'kelas' => 2]))->toThrow(InvalidArgumentException::class, 'sudah ada');

    $this->pembuat->bersihkan();
    $this->app->detectEnvironment(fn () => 'production');
    expect(fn () => $this->pembuat->buat(['siswa' => 4]))->toThrow(InvalidArgumentException::class, 'produksi');
});

it('pembersihan menghapus semua data uji dan tidak menyentuh data lain', function () {
    // Data fiktif lain yang tidak boleh tersentuh pembersihan.
    Guru::query()->create(['nama' => 'Guru Biasa', 'nik' => '55']);
    Siswa::query()->create(['nama' => 'Siswa Biasa', 'nisn' => '1234567890']);
    User::factory()->create(['username' => 'orang.biasa']);
    $sebelum = ['siswa' => DB::table('siswa')->count(), 'kelas' => DB::table('kelas')->count(), 'users' => DB::table('users')->count(), 'guru' => DB::table('guru')->count(), 'sesi' => DB::table('sesi_pembelajaran')->count(), 'presensi' => DB::table('presensi')->count()];

    $this->pembuat->buat(['siswa' => 15, 'guru' => 3, 'kelas' => 3, 'jam' => 2, 'hari' => 3]);
    $hapus = $this->pembuat->bersihkan();

    expect($hapus['kelas'])->toBe(3)->and($hapus['siswa'])->toBe(15)->and($hapus['guru'])->toBe(3)
        ->and(['siswa' => DB::table('siswa')->count(), 'kelas' => DB::table('kelas')->count(), 'users' => DB::table('users')->count(), 'guru' => DB::table('guru')->count(), 'sesi' => DB::table('sesi_pembelajaran')->count(), 'presensi' => DB::table('presensi')->count()])->toBe($sebelum)
        ->and(DB::table('model_has_roles')->whereNotIn('model_id', DB::table('users')->select('id'))->count())->toBe(0);
});

it('perintah artisan membuat lalu membersihkan', function () {
    $this->artisan('beban:siapkan', ['--siswa' => 6, '--guru' => 2, '--kelas' => 2, '--jam' => 2, '--hari' => 1])->assertSuccessful();
    expect(DB::table('siswa')->where('nisn', 'like', 'B%')->count())->toBe(6);

    $this->artisan('beban:siapkan', ['--siswa' => 6])->assertFailed();
    $this->artisan('beban:bersihkan')->assertSuccessful();
    expect(DB::table('siswa')->where('nisn', 'like', 'B%')->count())->toBe(0);
});
