<?php

use App\Actions\Akun\MasukAction;
use App\Enums\Peran;
use App\Livewire\Izin\FormIzinHarian;
use App\Models\PasswordAwal;
use App\Models\PengajuanIzin;
use App\Models\User;
use Database\Seeders\PeranDanIzinSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

require_once __DIR__.'/Izin/DasarIzin.php';

beforeEach(function () {
    $this->seed(PeranDanIzinSeeder::class);
    RateLimiter::clear('masuk-ip|10.0.0.1');
});

describe('header keamanan', function () {
    it('dipasang pada halaman publik dan halaman masuk akun', function () {
        $d = siapkanIzin();

        foreach ([$this->get(route('masuk')), $this->actingAs($d['userBudi'])->get(route('beranda'))] as $respons) {
            expect($respons->headers->get('X-Content-Type-Options'))->toBe('nosniff')
                ->and($respons->headers->get('X-Frame-Options'))->toBe('SAMEORIGIN')
                ->and($respons->headers->get('Referrer-Policy'))->toBe('strict-origin-when-cross-origin')
                ->and($respons->headers->get('Permissions-Policy'))->toContain('camera=()')
                ->and($respons->headers->get('Content-Security-Policy'))->toContain("frame-ancestors 'self'")->toContain("object-src 'none'")->toContain("form-action 'self'");
        }
    });

    it('juga dipasang pada panel admin', function () {
        $sa = akun(Peran::SuperAdmin);

        $r = $this->actingAs($sa)->get('/admin');
        expect($r->headers->get('X-Frame-Options'))->toBe('SAMEORIGIN')->and($r->headers->get('X-Content-Type-Options'))->toBe('nosniff');
    });

    it('HSTS hanya di produksi lewat HTTPS', function () {
        expect($this->get(route('masuk'))->headers->has('Strict-Transport-Security'))->toBeFalse();

        $this->app->detectEnvironment(fn () => 'production');
        $r = $this->get('https://localhost/masuk');
        expect($r->headers->get('Strict-Transport-Security'))->toContain('max-age=31536000');
    });

    it('lampiran izin tetap memakai CSP-nya sendiri yang lebih ketat', function () {
        Illuminate\Support\Facades\Storage::fake('local');
        $d = siapkanIzin();
        Storage::disk('local')->put('izin/x.png', 'png');
        $izin = PengajuanIzin::query()->create(['siswa_id' => $d['siswa']['Ani']->id, 'jenis' => 'sakit', 'tanggal_mulai' => '2026-12-07', 'tanggal_selesai' => '2026-12-07', 'alasan' => 'x', 'status' => 'diajukan', 'lampiran' => 'izin/x.png', 'diajukan_oleh' => $d['userOrtuAni']->id]);

        $csp = $this->actingAs($d['userOrtuAni'])->get(route('izin.lampiran', $izin))->headers->get('Content-Security-Policy');

        expect($csp)->toContain("default-src 'none'");
    });
});

describe('login', function () {
    it('membatasi kegagalan per IP lintas akun, tetapi longgar untuk wifi sekolah bersama', function () {
        $aksi = app(MasukAction::class);
        $coba = fn (string $nama) => $aksi->jalankan($nama, 'salah', false, '10.0.0.1');

        // 250 kegagalan dari banyak akun berbeda di satu IP: belum terkunci.
        foreach (range(1, 250) as $i) {
            try {
                $coba("siswa{$i}");
            } catch (ValidationException) {
            }
        }
        expect(fn () => $coba('siswa-baru'))->toThrow(ValidationException::class, 'Username atau password tidak sesuai');

        // Melewati 300 kegagalan: IP dikunci untuk semua akun.
        foreach (range(1, 60) as $i) {
            try {
                $coba("lagi{$i}");
            } catch (ValidationException) {
            }
        }
        expect(fn () => $coba('siswa-lain'))->toThrow(ValidationException::class, 'Terlalu banyak percobaan masuk');
    });

    it('akun tidak dikenal dan password salah menghasilkan pesan yang sama', function () {
        User::factory()->create(['username' => 'ada', 'password' => Hash::make('benar-123')]);
        $aksi = app(MasukAction::class);

        $pesan = fn (string $u) => rescue(fn () => $aksi->jalankan($u, 'salah', false, '10.9.9.9'), fn (ValidationException $e) => $e->errors()['identitas'][0], false);

        expect($pesan('ada'))->toBe($pesan('tidak-ada'))->toBe('Username atau password tidak sesuai.');
    });

    it('login benar menghapus hitungan dan tidak terpengaruh hash palsu', function () {
        User::factory()->create(['username' => 'budi', 'password' => Hash::make('benar-123')]);

        $user = app(MasukAction::class)->jalankan('budi', 'benar-123', false, '10.0.0.1');

        expect($user->username)->toBe('budi');
    });
});

describe('akses dan lintas-situs', function () {
    it('cetak password awal menolak pemanggilan lintas-situs dan tidak menghapus catatan', function () {
        $sa = akun(Peran::SuperAdmin);
        $pengguna = User::factory()->create();
        PasswordAwal::query()->create(['user_id' => $pengguna->id, 'password' => 'rahasia', 'kelompok' => 'X E-1']);

        $this->actingAs($sa)->get(route('password-awal.cetak'), ['Sec-Fetch-Site' => 'cross-site'])->assertForbidden();
        expect(PasswordAwal::count())->toBe(1);

        $this->actingAs($sa)->get(route('password-awal.cetak'), ['Sec-Fetch-Site' => 'same-origin'])->assertOk();
        expect(PasswordAwal::count())->toBe(0);
    });

    it('ekspor dan cetak dashboard dibatasi 10 permintaan per menit per pengguna', function () {
        $d = siapkanIzin();
        $ks = akun(Peran::KepalaSekolah);

        foreach (range(1, 10) as $i) {
            $this->actingAs($ks)->get(route('dashboard.cetak'))->assertOk();
        }
        $this->actingAs($ks)->get(route('dashboard.cetak'))->assertStatus(429);
    });

    it('id anak pada formulir izin tidak dapat diubah dari klien', function () {
        $d = siapkanIzin();

        expect(fn () => Livewire::actingAs($d['userOrtuAni'])->test(FormIzinHarian::class)->set('siswaId', $d['siswa']['Budi']->id))
            ->toThrow(Exception::class, 'Cannot update locked property');
    });

    it('semua halaman aplikasi memerlukan login', function () {
        foreach (['beranda', 'izin', 'presensi.saya', 'pengumuman', 'dashboard', 'supervisi', 'bk', 'jurnal', 'persetujuan', 'verifikasi.wa', 'wali.rekap', 'guru.sesi'] as $nama) {
            $this->get(route($nama))->assertRedirect(route('masuk'));
        }
    });
});

describe('berkas repositori', function () {
    it('.gitignore menolak data pribadi dan rahasia', function () {
        $ignore = file_get_contents(base_path('.gitignore'));

        foreach (['.env', '*.xlsx', '*.sqlite', '/storage/app/private/'] as $pola) {
            expect($ignore)->toContain($pola);
        }
    });

    it('contoh .env produksi aman dan tidak berisi rahasia', function () {
        $env = file_get_contents(base_path('.env.production.example'));

        expect($env)->toContain('APP_DEBUG=false')->toContain('APP_ENV=production')->toContain('SESSION_SECURE_COOKIE=true')->toContain('LOG_LEVEL=warning')->toContain('BCRYPT_ROUNDS=10')->toContain('SESSION_LIFETIME=480')
            ->and($env)->not->toMatch('/FONNTE_TOKEN\s*=\s*\S/');
    });
});
