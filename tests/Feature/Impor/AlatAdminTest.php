<?php

use App\Actions\Akun\ResetPasswordAction;
use App\Actions\Siswa\PindahkanSiswa;
use App\Enums\JenisImpor;
use App\Enums\Peran;
use App\Imports\Dapodik\PembacaDapodik;
use App\Imports\Dapodik\TemplateGuru;
use App\Models\AuditLog;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\PasswordAwal;
use App\Models\Rombel;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Database\Seeders\PeranDanIzinSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->seed(PeranDanIzinSeeder::class);
});

function adminTu(): User
{
    $user = User::factory()->create();
    $user->assignRole(Peran::AdminTu->value);

    return $user;
}

it('mencetak password awal satu kali saja', function () {
    $siswa = User::factory()->create(['name' => 'Ani', 'username' => '0011223344']);
    PasswordAwal::query()->create(['user_id' => $siswa->id, 'password' => 'RahasiaAwal7', 'kelompok' => 'X E-1']);
    $admin = adminTu();

    $this->actingAs($admin)->get('/alat/cetak-password-awal')
        ->assertOk()
        ->assertSee('RahasiaAwal7')
        ->assertSee('X E-1')
        ->assertSee('0011223344');

    expect(PasswordAwal::query()->count())->toBe(0);

    $this->actingAs($admin)->get('/alat/cetak-password-awal')->assertNotFound();
    expect(AuditLog::query()->where('aksi', 'password_awal.cetak')->exists())->toBeTrue();
});

it('dapat mencetak password awal per kelompok saja', function () {
    $a = User::factory()->create(['username' => 'a1']);
    $b = User::factory()->create(['username' => 'b1']);
    PasswordAwal::query()->create(['user_id' => $a->id, 'password' => 'PasswordKelasA', 'kelompok' => 'X E-1']);
    PasswordAwal::query()->create(['user_id' => $b->id, 'password' => 'PasswordKelasB', 'kelompok' => 'X E-2']);

    $this->actingAs(adminTu())->get('/alat/cetak-password-awal?kelompok=X E-1')
        ->assertOk()->assertSee('PasswordKelasA')->assertDontSee('PasswordKelasB');

    expect(PasswordAwal::query()->count())->toBe(1);
});

it('melarang halaman cetak password bagi yang bukan pengelola akun', function () {
    $guru = User::factory()->create();
    $guru->assignRole(Peran::Guru->value);
    PasswordAwal::query()->create(['user_id' => User::factory()->create()->id, 'password' => 'x12345678', 'kelompok' => 'K']);

    $this->actingAs($guru)->get('/alat/cetak-password-awal')->assertForbidden();

    expect(PasswordAwal::query()->count())->toBe(1);
});

it('mengalihkan tamu dari halaman cetak password ke halaman masuk', function () {
    $this->get('/alat/cetak-password-awal')->assertRedirect(route('masuk'));
});

it('reset password membuat password acak baru yang wajib diganti dan dapat dicetak sekali', function () {
    $user = User::factory()->create(['username' => 'guru9', 'must_change_password' => false]);

    $baru = app(ResetPasswordAction::class)->jalankan($user, 'Guru');

    $user->refresh();
    expect(Hash::check($baru, $user->password))->toBeTrue()
        ->and(Hash::check('password', $user->password))->toBeFalse()
        ->and($user->must_change_password)->toBeTrue()
        ->and(PasswordAwal::query()->where('user_id', $user->id)->first()->password)->toBe($baru)
        ->and(AuditLog::query()->where('aksi', 'password.reset')->exists())->toBeTrue();
});

it('mengunduh template Excel guru yang dapat dibaca importer', function () {
    $this->actingAs(adminTu())->get('/alat/template-guru')
        ->assertOk()
        ->assertDownload('template-guru.xlsx');

    $path = tempnam(sys_get_temp_dir(), 'tpl').'.xlsx';
    app(TemplateGuru::class)->tulis($path);

    expect(iterator_to_array(app(PembacaDapodik::class)->baris($path, JenisImpor::Guru)))->toBe([]);
    unlink($path);
});

it('template guru memuat kolom yang sama dengan impor', function () {
    expect(TemplateGuru::KOLOM)->toContain('Nama', 'NIK', 'NIP', 'NUPTK', 'Tugas Tambahan', 'Email');
});

it('memindahkan siswa antar kelas dengan riwayat penempatan', function () {
    $ta = TahunAjaran::query()->create(['nama' => '2026/2027', 'tanggal_mulai' => '2026-07-13', 'tanggal_selesai' => '2027-06-26', 'aktif' => true]);
    $k1 = Kelas::query()->create(['tahun_ajaran_id' => $ta->id, 'tingkat' => 10, 'nama' => 'X E-1']);
    $k2 = Kelas::query()->create(['tahun_ajaran_id' => $ta->id, 'tingkat' => 10, 'nama' => 'X E-2']);
    $siswa = Siswa::query()->create(['nama' => 'Ani', 'nisn' => '0012345678']);
    Rombel::query()->create(['kelas_id' => $k1->id, 'siswa_id' => $siswa->id, 'tanggal_mulai' => '2026-07-13']);

    app(PindahkanSiswa::class)->jalankan($siswa, $k2, 'Pindah peminatan');

    $riwayat = Rombel::query()->where('siswa_id', $siswa->id)->orderBy('id')->get();
    expect($riwayat)->toHaveCount(2)
        ->and($riwayat[0]->tanggal_selesai)->not->toBeNull()
        ->and($riwayat[1]->kelas_id)->toBe($k2->id)
        ->and($riwayat[1]->tanggal_selesai)->toBeNull()
        ->and(AuditLog::query()->where('aksi', 'siswa.pindah_kelas')->value('alasan'))->toBe('Pindah peminatan');

    // Memindahkan ke kelas yang sama tidak menambah riwayat.
    app(PindahkanSiswa::class)->jalankan($siswa, $k2);
    expect(Rombel::query()->where('siswa_id', $siswa->id)->count())->toBe(2);
});

it('NISN siswa dan NIK guru unik', function () {
    Siswa::query()->create(['nama' => 'A', 'nisn' => '0012345678']);
    expect(fn () => Siswa::query()->create(['nama' => 'B', 'nisn' => '0012345678']))->toThrow(QueryException::class);
});

it('NIK guru unik', function () {
    Guru::query()->create(['nama' => 'A', 'nik' => '3471000000000001']);
    expect(fn () => Guru::query()->create(['nama' => 'B', 'nik' => '3471000000000001']))->toThrow(QueryException::class);
});

it('foreign key penugasan mengarah ke guru dan kelas yang ada', function () {
    $ta = TahunAjaran::query()->create(['nama' => '2026/2027', 'tanggal_mulai' => '2026-07-13', 'tanggal_selesai' => '2027-06-26']);

    expect(fn () => DB::table('wali_kelas')->insert([
        'guru_id' => 999, 'kelas_id' => 999, 'tahun_ajaran_id' => $ta->id, 'created_at' => now(), 'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});
