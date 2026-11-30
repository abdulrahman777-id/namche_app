<?php

use App\Actions\Pengumuman\HapusPengumuman;
use App\Actions\Pengumuman\TerbitkanPengumuman;
use App\Enums\KejadianWa;
use App\Enums\Peran;
use App\Enums\SasaranPengumuman;
use App\Livewire\Beranda;
use App\Livewire\Pengumuman\DaftarPengumuman;
use App\Livewire\Pengumuman\KelolaPengumuman;
use App\Models\AuditLog;
use App\Models\Kelas;
use App\Models\NotifikasiWa;
use App\Models\OrangTua;
use App\Models\Pengumuman;
use App\Models\Rombel;
use App\Models\Siswa;
use App\Services\Fonnte\AntreanWa;
use App\Services\Fonnte\PengirimAntrean;
use Database\Seeders\PeranDanIzinSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

require_once __DIR__.'/../Wa/DasarWa.php';

beforeEach(function () {
    $this->seed(PeranDanIzinSeeder::class);
    $this->d = siapkanIzin();
    $this->tu = akun(Peran::AdminTu);
    $this->terbit = fn (string $judul = 'Libur', SasaranPengumuman $s = SasaranPengumuman::Semua, ?int $tingkat = null, ?int $kelas = null, bool $wa = false, $user = null, string $isi = 'Sekolah libur besok.') => app(TerbitkanPengumuman::class)
        ->jalankan($user ?? $this->tu, $judul, $isi, $s, $tingkat, $kelas, $wa);
});

afterEach(fn () => Carbon::setTestNow());

describe('penerbitan', function () {
    it('Admin/TU, Waka, dan Super Admin dapat menerbitkan dan tercatat di audit log', function () {
        foreach ([$this->tu, $this->d['userWakaKes'], akun(Peran::SuperAdmin)] as $user) {
            expect(($this->terbit)('Judul', SasaranPengumuman::Semua, null, null, false, $user)->dibuat_oleh)->toBe($user->id);
        }

        expect(Pengumuman::count())->toBe(3)->and(AuditLog::query()->where('aksi', 'pengumuman.terbitkan')->count())->toBe(3);
    });

    it('guru, siswa, orang tua, dan kepala sekolah tidak dapat menerbitkan', function () {
        foreach ([$this->d['userBudi'], $this->d['userAni'], $this->d['userOrtuAni'], akun(Peran::KepalaSekolah)] as $user) {
            expect(fn () => ($this->terbit)('x', SasaranPengumuman::Semua, null, null, false, $user))->toThrow(AuthorizationException::class);
            $this->actingAs($user)->get(route('pengumuman.kelola'))->assertForbidden();
        }
    });

    it('memvalidasi judul, isi, angkatan, dan kelas', function () {
        $coba = fn (array $arg) => fn () => app(TerbitkanPengumuman::class)->jalankan($this->tu, ...$arg);

        expect($coba(['', 'isi', SasaranPengumuman::Semua, null, null, false]))->toThrow(ValidationException::class, 'Judul wajib')
            ->and($coba(['J', '  ', SasaranPengumuman::Semua, null, null, false]))->toThrow(ValidationException::class, 'Isi pengumuman wajib')
            ->and($coba([str_repeat('x', 151), 'isi', SasaranPengumuman::Semua, null, null, false]))->toThrow(ValidationException::class, '150')
            ->and($coba(['J', str_repeat('x', 2001), SasaranPengumuman::Semua, null, null, false]))->toThrow(ValidationException::class, '2000')
            ->and($coba(['J', str_repeat('x', 1001), SasaranPengumuman::Semua, null, null, true]))->toThrow(ValidationException::class, 'WhatsApp maksimal 1000')
            ->and($coba(['J', 'isi', SasaranPengumuman::Angkatan, 13, null, false]))->toThrow(ValidationException::class, 'Pilih angkatan')
            ->and($coba(['J', 'isi', SasaranPengumuman::Kelas, null, 9999, false]))->toThrow(ValidationException::class, 'Pilih kelas');

        expect(($this->terbit)('J', SasaranPengumuman::Semua, null, null, false, null, str_repeat('x', 1500))->exists)->toBeTrue(); // tanpa WA boleh panjang
    });

    it('sasaran angkatan dan kelas menyimpan hanya nilai yang relevan', function () {
        $a = ($this->terbit)('A', SasaranPengumuman::Angkatan, 10, $this->d['k1']->id);
        $k = ($this->terbit)('K', SasaranPengumuman::Kelas, 10, $this->d['k1']->id);

        expect($a->kelas_id)->toBeNull()->and($a->tingkat)->toBe(10)->and($a->labelSasaran())->toBe('Angkatan X')
            ->and($k->tingkat)->toBeNull()->and($k->kelas_id)->toBe($this->d['k1']->id)->and($k->labelSasaran())->toBe('Kelas X E-1');
    });

    it('menghapus: pembuat dan Super Admin boleh, TU lain tidak', function () {
        $p = ($this->terbit)();
        $lain = akun(Peran::AdminTu);

        expect(fn () => app(HapusPengumuman::class)->jalankan($lain, $p))->toThrow(AuthorizationException::class)
            ->and(fn () => app(HapusPengumuman::class)->jalankan($this->d['userBudi'], $p))->toThrow(AuthorizationException::class);

        app(HapusPengumuman::class)->jalankan($this->tu, $p);
        expect(Pengumuman::count())->toBe(0)->and(AuditLog::query()->where('aksi', 'pengumuman.hapus')->exists())->toBeTrue();

        app(HapusPengumuman::class)->jalankan(akun(Peran::SuperAdmin), ($this->terbit)());
        expect(Pengumuman::count())->toBe(0);
    });
});

describe('siapa melihat apa', function () {
    beforeEach(function () {
        $this->k3 = Kelas::query()->create(['tahun_ajaran_id' => $this->d['ta']->id, 'tingkat' => 11, 'nama' => 'XI F-1']);
        ($this->terbit)('Untuk semua');
        ($this->terbit)('Angkatan X', SasaranPengumuman::Angkatan, 10);
        ($this->terbit)('Angkatan XI', SasaranPengumuman::Angkatan, 11);
        ($this->terbit)('Kelas X E-1', SasaranPengumuman::Kelas, null, $this->d['k1']->id);
        ($this->terbit)('Kelas X E-2', SasaranPengumuman::Kelas, null, $this->d['k2']->id);
        ($this->terbit)('Kelas XI F-1', SasaranPengumuman::Kelas, null, $this->k3->id);
        $this->judul = fn ($user) => Livewire::actingAs($user)->test(DaftarPengumuman::class)->viewData('pengumuman')->pluck('judul')->sort()->values()->all();
    });

    it('siswa dan orang tua hanya melihat sasaran yang mencakup kelasnya', function () {
        $diharapkan = ['Angkatan X', 'Kelas X E-1', 'Untuk semua'];

        expect(($this->judul)($this->d['userAni']))->toBe($diharapkan)
            ->and(($this->judul)($this->d['userOrtuAni']))->toBe($diharapkan);
    });

    it('staf melihat semua pengumuman', function () {
        expect(($this->judul)($this->d['userBudi']))->toHaveCount(6)
            ->and(($this->judul)($this->tu))->toHaveCount(6)
            ->and(($this->judul)(akun(Peran::KepalaSekolah)))->toHaveCount(6);
    });

    it('orang tua dengan anak di dua angkatan melihat keduanya', function () {
        $adik = Siswa::query()->create(['nama' => 'Adik', 'nisn' => '9999999999']);
        Rombel::query()->create(['kelas_id' => $this->k3->id, 'siswa_id' => $adik->id, 'tanggal_mulai' => '2026-07-13']);
        OrangTua::query()->create(['siswa_id' => $adik->id, 'user_id' => $this->d['userOrtuAni']->id, 'hubungan' => 'ibu', 'nama' => 'Ibu']);

        expect(($this->judul)($this->d['userOrtuAni']))->toContain('Angkatan XI')->toContain('Kelas XI F-1')->toContain('Angkatan X');
    });

    it('siswa tanpa penempatan kelas hanya melihat pengumuman untuk semua', function () {
        $baru = Siswa::query()->create(['nama' => 'Baru', 'nisn' => '8888888888']);
        $u = akun(Peran::Siswa);
        $baru->update(['user_id' => $u->id]);

        expect(($this->judul)($u))->toBe(['Untuk semua']);
    });

    it('Beranda menandai pengumuman baru 3 hari terakhir', function () {
        Livewire::actingAs($this->d['userAni'])->test(Beranda::class)->assertSee('3 baru');

        Carbon::setTestNow(now()->addDays(4));
        Livewire::actingAs($this->d['userAni'])->test(Beranda::class)->assertDontSee('baru');
    });
});

describe('WhatsApp opsional', function () {
    beforeEach(function () {
        $this->ibuAni = OrangTua::query()->where('siswa_id', $this->d['siswa']['Ani']->id)->first();
        $this->ibuBudi = OrangTua::query()->where('siswa_id', $this->d['siswa']['Budi']->id)->first();
    });

    it('mengantre satu pesan per nomor terverifikasi pada sasaran', function () {
        verifikasiOrangTua($this->ibuAni, '081234567801');
        verifikasiOrangTua($this->ibuBudi, '081234567802');
        OrangTua::query()->where('siswa_id', $this->d['siswa']['Citra']->id)->delete();
        OrangTua::query()->create(['siswa_id' => $this->d['siswa']['Citra']->id, 'hubungan' => 'ibu', 'nama' => 'Ibu Citra', 'no_wa' => '081234567803']); // belum terverifikasi

        $p = ($this->terbit)('Rapat', SasaranPengumuman::Kelas, null, $this->d['k1']->id, true, null, 'Rapat wali murid Sabtu.');

        $pesan = NotifikasiWa::query()->where('kejadian', 'pengumuman')->get();
        expect($pesan->pluck('target')->sort()->values()->all())->toBe(['6281234567801', '6281234567802'])
            ->and($pesan[0]->pesan)->toContain('PENGUMUMAN: Rapat')->toContain('Rapat wali murid Sabtu.')
            ->and($p->fresh()->wa_diantre)->toBe(2);
    });

    it('nomor yang sama untuk beberapa anak hanya menerima satu pesan', function () {
        verifikasiOrangTua($this->ibuAni, '081234567801');
        verifikasiOrangTua($this->ibuBudi, '081234567801');

        ($this->terbit)('Rapat', SasaranPengumuman::Semua, null, null, true);

        expect(NotifikasiWa::query()->where('kejadian', 'pengumuman')->count())->toBe(1);
    });

    it('sasaran membatasi penerima', function () {
        verifikasiOrangTua($this->ibuAni, '081234567801');

        ($this->terbit)('XI', SasaranPengumuman::Angkatan, 11, null, true);
        expect(NotifikasiWa::count())->toBe(0);

        ($this->terbit)('X', SasaranPengumuman::Angkatan, 10, null, true);
        expect(NotifikasiWa::count())->toBe(1);
    });

    it('tanpa opsi WhatsApp tidak ada pesan', function () {
        verifikasiOrangTua($this->ibuAni);

        ($this->terbit)('Biasa', SasaranPengumuman::Semua, null, null, false);

        expect(NotifikasiWa::count())->toBe(0);
    });

    it('pengumuman dikirim paling akhir setelah pesan alpa dan izin', function () {
        waktuUji();
        aktifkanWa();
        verifikasiOrangTua($this->ibuAni, '081234567801');
        ($this->terbit)('Rapat', SasaranPengumuman::Semua, null, null, true);
        app(AntreanWa::class)->antre(KejadianWa::Alpa, '081234567899', ['nama_siswa' => 'X']);

        app(PengirimAntrean::class)->gunakanTidur(fn () => null)->proses();

        expect(permintaanKirim()[0]['target'])->toBe('6281234567899')->and(permintaanKirim()[1]['target'])->toBe('6281234567801');
    });
});

describe('halaman', function () {
    it('mengelola: terbitkan lewat formulir, perkiraan WhatsApp tampil, hapus', function () {
        verifikasiOrangTua(OrangTua::query()->where('siswa_id', $this->d['siswa']['Ani']->id)->first(), '081234567801');
        $halaman = Livewire::actingAs($this->tu)->test(KelolaPengumuman::class);

        $halaman->set('kirimWa', true)->assertSee('1')->assertSee('nomor terverifikasi')
            ->set('judul', 'Upacara')->set('isi', 'Upacara hari Senin.')->set('sasaran', 'angkatan')->set('tingkat', '10')
            ->call('terbitkan')->assertHasNoErrors()->assertSee('Pengumuman diterbitkan.');

        $p = Pengumuman::first();
        expect($p->judul)->toBe('Upacara')->and($p->sasaran)->toBe(SasaranPengumuman::Angkatan)->and($p->wa_diantre)->toBe(1);

        $halaman->call('hapus', $p->id)->assertSee('Pengumuman dihapus.');
        expect(Pengumuman::count())->toBe(0);
    });

    it('menampilkan galat validasi di formulir', function () {
        Livewire::actingAs($this->tu)->test(KelolaPengumuman::class)->call('terbitkan')->assertHasErrors(['judul']);
    });

    it('TU lain tidak dapat menghapus pengumuman orang lain lewat halaman', function () {
        $p = ($this->terbit)();

        Livewire::actingAs(akun(Peran::AdminTu))->test(KelolaPengumuman::class)->call('hapus', $p->id)->assertForbidden();
    });

    it('daftar menampilkan isi dan label sasaran', function () {
        ($this->terbit)('Kelas saja', SasaranPengumuman::Kelas, null, $this->d['k1']->id, false, null, "Baris satu\nBaris dua");

        Livewire::actingAs($this->d['userAni'])->test(DaftarPengumuman::class)->assertSee('Kelas saja')->assertSee('Kelas X E-1')->assertSee('Baris dua');
    });

    it('isi pengumuman tidak dapat menyisipkan HTML', function () {
        ($this->terbit)('<script>alert(1)</script>', SasaranPengumuman::Semua, null, null, false, null, '<img src=x onerror=alert(1)>');

        Livewire::actingAs($this->d['userAni'])->test(DaftarPengumuman::class)
            ->assertDontSeeHtml('<script>alert(1)</script>')->assertDontSeeHtml('<img src=x')->assertSee('&lt;script&gt;', false);
    });

    it('halaman daftar memerlukan login', function () {
        $this->get(route('pengumuman'))->assertRedirect(route('masuk'));
    });
});
