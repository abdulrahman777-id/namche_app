<?php

use App\Enums\KejadianWa;
use App\Enums\Peran;
use App\Jobs\KirimNotifikasiWaJob;
use App\Livewire\LupaPassword;
use App\Models\AuditLog;
use App\Models\NotifikasiWa;
use App\Models\OrangTua;
use App\Services\Fonnte\PengirimAntrean;
use App\Services\Fonnte\ResetPasswordWa;
use Database\Seeders\PeranDanIzinSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

require_once __DIR__.'/DasarWa.php';

beforeEach(function () {
    $this->seed(PeranDanIzinSeeder::class);
    $this->d = siapkanIzin();
    $this->ortu = $this->d['userOrtuAni'];
    $this->ortu->forceFill(['username' => '12345', 'password' => 'PasswordLama1'])->save();
    $this->ibu = OrangTua::query()->where('siswa_id', $this->d['siswa']['Ani']->id)->first();
    $this->reset = app(ResetPasswordWa::class);
    $this->kode = fn () => preg_match('/\b(\d{6})\b/', (string) NotifikasiWa::query()->where('kejadian', 'reset_password')->latest('id')->value('pesan'), $m) ? $m[1] : null;
    RateLimiter::clear('reset-wa-ip|10.1.1.1');
    Queue::fake();
});

afterEach(fn () => Carbon::setTestNow());

describe('meminta kode', function () {
    it('mengirim kode ke nomor terverifikasi dan memicu worker', function () {
        aktifkanWa();
        verifikasiOrangTua($this->ibu, '081234567801');

        $this->reset->minta('12345', '10.1.1.1');

        $pesan = NotifikasiWa::query()->where('kejadian', 'reset_password')->first();
        expect($pesan->target)->toBe('6281234567801')->and(($this->kode)())->toMatch('/^\d{6}$/')
            ->and(DB::table('reset_password_wa')->value('kode_hash'))->not->toBe(($this->kode)());
        Queue::assertPushed(KirimNotifikasiWaJob::class);
    });

    it('tidak mengirim apa pun (dan tidak galat) bila akun tidak ada, nomor belum terverifikasi, atau bukan orang tua', function () {
        aktifkanWa();
        $siswa = $this->d['userAni']; // akun siswa
        $this->ibu->update(['no_wa' => '081234567801']); // belum terverifikasi

        foreach (['12345', 'tidak-ada', '', $siswa->username, $this->d['userBudi']->username] as $identitas) {
            $this->reset->minta((string) $identitas, '10.1.1.1');
        }
        verifikasiOrangTua($this->ibu, '081234567801');
        $this->reset->minta((string) $this->d['userSiti']->username, '10.1.1.1');
        $this->reset->minta((string) akun(Peran::SuperAdmin)->username, '10.1.1.1');

        expect(NotifikasiWa::count())->toBe(0);
    });

    it('layanan WhatsApp mati: tidak mengirim', function () {
        verifikasiOrangTua($this->ibu);

        $this->reset->minta('12345', '10.1.1.1');

        expect(NotifikasiWa::count())->toBe(0);
    });

    it('jeda 1 menit dan maksimal 5 per jam diam-diam, tanpa membocorkan', function () {
        aktifkanWa();
        verifikasiOrangTua($this->ibu);
        $this->reset->minta('12345', '10.1.1.1');
        $this->reset->minta('12345', '10.1.1.1'); // dalam 1 menit: diabaikan
        expect(NotifikasiWa::count())->toBe(1);

        foreach ([2, 4, 6, 8, 10] as $m) {
            waktuUji(SENIN_UJI, sprintf('08:%02d:00', $m));
            $this->reset->minta('12345', '10.1.1.1');
        }
        expect(NotifikasiWa::count())->toBe(5);
    });

    it('membatasi per IP', function () {
        for ($i = 0; $i < ResetPasswordWa::MAKS_PER_IP; $i++) {
            $this->reset->minta("x{$i}", '10.1.1.1');
        }

        expect(fn () => $this->reset->minta('apa-saja', '10.1.1.1'))->toThrow(ValidationException::class, 'Terlalu banyak');
        $this->reset->minta('apa-saja', '10.1.1.2'); // IP lain tidak terpengaruh
    });
});

describe('mengubah password', function () {
    beforeEach(function () {
        aktifkanWa();
        verifikasiOrangTua($this->ibu);
        $this->reset->minta('12345', '10.1.1.1');
    });

    it('kode benar mengganti password, menutup kode dan sesi, tanpa wajib ganti, dan tercatat di audit', function () {
        DB::table('sessions')->insert(['id' => 'abc', 'user_id' => $this->ortu->id, 'payload' => '', 'last_activity' => time()]);
        config(['session.driver' => 'database']);

        $this->reset->ubah('12345', ' '.($this->kode)().' ', 'PasswordBaru99', '10.1.1.1');

        $this->ortu->refresh();
        expect(Hash::check('PasswordBaru99', $this->ortu->password))->toBeTrue()->and(Hash::check('PasswordLama1', $this->ortu->password))->toBeFalse()
            ->and($this->ortu->must_change_password)->toBeFalse()
            ->and(DB::table('reset_password_wa')->count())->toBe(0)->and(DB::table('sessions')->where('user_id', $this->ortu->id)->count())->toBe(0);

        $audit = AuditLog::query()->where('aksi', 'password.reset_wa')->first();
        expect($audit->user_id)->toBe($this->ortu->id)->and(json_encode($audit->getAttributes()))->not->toContain('PasswordBaru99')->not->toContain(($this->kode)() ?? 'x');
    });

    it('kode tidak dapat dipakai dua kali', function () {
        $kode = ($this->kode)();
        $this->reset->ubah('12345', $kode, 'PasswordBaru99', '10.1.1.1');

        expect(fn () => $this->reset->ubah('12345', $kode, 'PasswordLain88', '10.1.1.1'))->toThrow(ValidationException::class, 'salah atau sudah kedaluwarsa');
    });

    it('kode salah ditolak dan setelah 5 kali kode mati walau yang benar dimasukkan', function () {
        $benar = ($this->kode)();
        $salah = $benar === '000000' ? '111111' : '000000';

        foreach (range(1, ResetPasswordWa::MAKS_SALAH) as $i) {
            expect(fn () => $this->reset->ubah('12345', $salah, 'PasswordBaru99', '10.1.1.1'))->toThrow(ValidationException::class);
        }
        expect(fn () => $this->reset->ubah('12345', $benar, 'PasswordBaru99', '10.1.1.1'))->toThrow(ValidationException::class)
            ->and(Hash::check('PasswordLama1', $this->ortu->fresh()->password))->toBeTrue();
    });

    it('kode kedaluwarsa setelah 10 menit', function () {
        $kode = ($this->kode)();
        waktuUji(SENIN_UJI, '08:11:00');

        expect(fn () => $this->reset->ubah('12345', $kode, 'PasswordBaru99', '10.1.1.1'))->toThrow(ValidationException::class, 'kedaluwarsa');
    });

    it('galat sama untuk akun yang tidak ada (tidak membocorkan)', function () {
        $pesan = fn (string $id) => rescue(fn () => $this->reset->ubah($id, '123456', 'PasswordBaru99', '10.1.1.1'), fn (ValidationException $e) => $e->errors()['kode'][0], false);

        expect($pesan('tidak-ada'))->toBe($pesan('12345'));
    });

    it('menolak password pendek atau sama dengan username, tanpa menghabiskan kode', function () {
        $kode = ($this->kode)();

        expect(fn () => $this->reset->ubah('12345', $kode, 'pendek', '10.1.1.1'))->toThrow(ValidationException::class, 'minimal')
            ->and(fn () => $this->reset->ubah('12345', $kode, '12345', '10.1.1.1'))->toThrow(ValidationException::class, 'minimal');
        $this->reset->ubah('12345', $kode, 'PasswordBaru99', '10.1.1.1'); // kode masih berlaku
        expect(Hash::check('PasswordBaru99', $this->ortu->fresh()->password))->toBeTrue();
    });

    it('akun siswa tidak dapat memakai jalur ini walau kode terkirim ke nomor orang tua', function () {
        $kode = ($this->kode)();

        expect(fn () => $this->reset->ubah((string) $this->d['userAni']->username, $kode, 'PasswordBaru99', '10.1.1.1'))->toThrow(ValidationException::class);
    });

    it('kode terkirim lewat worker di luar jam kirim', function () {
        waktuUji(SENIN_UJI, '23:00:00');
        DB::table('notifikasi_wa')->delete();
        DB::table('reset_password_wa')->delete();
        $this->reset->minta('12345', '10.1.1.1');

        app(PengirimAntrean::class)->gunakanTidur(fn () => null)->proses();

        expect(permintaanKirim())->toHaveCount(1)->and(permintaanKirim()[0]['message'])->toContain(($this->kode)());
    });
});

describe('halaman', function () {
    it('alur lengkap di halaman lalu masuk dengan password baru', function () {
        aktifkanWa();
        verifikasiOrangTua($this->ibu);

        $h = Livewire::test(LupaPassword::class)->set('identitas', '12345')->call('minta')->assertSet('tahap', 'kode')->assertSee('Jika akun ditemukan');
        $h->set('kode', ($this->kode)())->set('passwordBaru', 'PasswordBaru99')->set('passwordBaru_confirmation', 'PasswordBaru99')
            ->call('ubah')->assertRedirect(route('masuk'));

        $this->get(route('masuk'))->assertOk();
        expect(Hash::check('PasswordBaru99', $this->ortu->fresh()->password))->toBeTrue();
    });

    it('tahap kode tampil sama untuk akun yang tidak ada dan validasi bekerja', function () {
        Livewire::test(LupaPassword::class)->set('identitas', 'tidak-ada')->call('minta')->assertSet('tahap', 'kode')->assertSee('Jika akun ditemukan')
            ->set('kode', '123456')->set('passwordBaru', 'PasswordBaru99')->set('passwordBaru_confirmation', 'beda')->call('ubah')->assertHasErrors(['passwordBaru'])
            ->set('passwordBaru_confirmation', 'PasswordBaru99')->call('ubah')->assertHasErrors(['kode']);
    });

    it('halaman hanya untuk tamu dan tertaut dari halaman masuk', function () {
        $this->get(route('masuk'))->assertSee('Lupa password?')->assertSee(route('lupa.password'));
        $this->get(route('lupa.password'))->assertOk()->assertSee('NIS anak');
        $this->actingAs($this->ortu)->get(route('lupa.password'))->assertRedirect(route('beranda'));
    });

    it('templat reset password tidak dapat dinonaktifkan dan memuat kode', function () {
        expect(KejadianWa::ResetPassword->dapatDinonaktifkan())->toBeFalse()->and(KejadianWa::ResetPassword->templatBawaan())->toContain('{kode}');
    });
});
