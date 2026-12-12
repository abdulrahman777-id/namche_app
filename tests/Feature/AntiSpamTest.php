<?php

use App\Actions\Pengumuman\TerbitkanPengumuman;
use App\Enums\KejadianWa;
use App\Enums\Peran;
use App\Enums\SasaranPengumuman;
use App\Livewire\Izin\FormIzinHarian;
use App\Models\NotifikasiWa;
use App\Models\Pengumuman;
use App\Services\Fonnte\TemplatPesan;
use App\Services\Fonnte\VerifikasiNomor;
use App\Services\Keamanan\PenyaringKonten;
use App\Services\Operasional\PemeriksaKesehatan;
use Database\Seeders\PeranDanIzinSeeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

require_once __DIR__.'/Izin/DasarIzin.php';
require_once __DIR__.'/Wa/DasarWa.php';

beforeEach(function () {
    $this->seed(PeranDanIzinSeeder::class);
});

describe('penyaring konten', function () {
    it('menolak tautan dalam berbagai bentuk', function (string $teks) {
        expect(PenyaringKonten::periksa($teks))->toBe(PenyaringKonten::PESAN_TAUTAN);
    })->with([
        'https://situs-asing.example/promo',
        'kunjungi www.contoh-iklan.com sekarang',
        'hubungi wa.me/628123456789',
        'gabung t.me/grupuntung',
        'klik bit.ly/abc123',
        'daftar di untung88.xyz',
        'daftar di untung88 dot vip',
        'daftar di untung88[.]top',
        'h t t p : / / contoh.id',
        "ww\u{200B}w.contoh.net",
    ]);

    it('menolak frasa judi online dan iklan, termasuk yang disamarkan', function (string $teks) {
        expect(PenyaringKonten::periksa($teks))->toBe(PenyaringKonten::PESAN_KATA);
    })->with([
        'SLOT GACOR hari ini',
        's l o t - g a c o r',
        's10t g4c0r',
        'situs.slot.88 terpercaya',
        'bandar T O G E L terbaik',
        "max\u{200B}win",
        'Bonus new member 100%',
        'main sbobet yuk',
    ]);

    it('meloloskan teks sekolah yang wajar', function (string $teks) {
        expect(PenyaringKonten::periksa($teks))->toBeNull();
    })->with([
        'Sakit demam, dirawat di rumah sakit',
        'Menghadiri acara keluarga di Surabaya',
        'Materi bab 3, dilanjutkan pertemuan berikutnya. Latihan soal no. 1-10.',
        'Siswa diberi pemahaman tentang bahaya judi online dan pinjol',
        'Selesai jam 15.15, pulang pukul 16.30',
        'Rapat di ruang 2.1 lantai 2',
        'Budi, Ani, dan Citra hadir',
    ]);

    it('tautan boleh bila diizinkan (pengumuman staf), frasa spam tetap ditolak', function () {
        expect(PenyaringKonten::periksa('Info lengkap di https://sman6-yogya.sch.id/ppdb', true))->toBeNull()
            ->and(PenyaringKonten::periksa('Info slot gacor https://x.example', true))->toBe(PenyaringKonten::PESAN_KATA);
    });

    it('pastikan() melempar galat per kolom', function () {
        expect(fn () => PenyaringKonten::pastikan(['alasan' => 'bersih', 'catatan' => 'lihat www.iklan.com']))
            ->toThrow(ValidationException::class);

        try {
            PenyaringKonten::pastikan(['alasan' => 'bersih', 'catatan' => 'lihat www.iklan.com']);
        } catch (ValidationException $e) {
            expect(array_keys($e->errors()))->toBe(['catatan']);
        }
    });
});

describe('penyaring terpasang di formulir', function () {
    it('izin harian oleh orang tua menolak tautan dan kata judi', function (string $alasan) {
        $d = siapkanIzin();

        Livewire::actingAs($d['userOrtuAni'])->test(FormIzinHarian::class)
            ->set('jenis', 'izin')->set('alasan', $alasan)->set('tanggalMulai', SENIN_UJI)->set('tanggalSelesai', SENIN_UJI)
            ->call('kirim')->assertHasErrors(['alasan']);
    })->with(['Klik https://iklan.example', 'daftar slot gacor']);
});

describe('pengumuman staf', function () {
    it('boleh memuat tautan resmi, tetapi frasa judi/iklan ditolak', function () {
        $tu = akun(Peran::AdminTu);
        $terbit = fn (string $isi) => fn () => app(TerbitkanPengumuman::class)->jalankan($tu, 'Info PPDB', $isi, SasaranPengumuman::Semua, null, null, false);

        expect($terbit('Formulir di https://sman6-yogya.sch.id/ppdb')())->toBeInstanceOf(Pengumuman::class)
            ->and($terbit('Daftar slot gacor di https://x.example'))->toThrow(ValidationException::class, 'tidak diperbolehkan');
    });
});

describe('pesan WhatsApp', function () {
    it('teks pengguna yang membawa tautan atau iklan tidak diteruskan', function () {
        $pesan = app(TemplatPesan::class)->render(KejadianWa::IzinBaru, ['nama_siswa' => 'Ani', 'alasan' => 'cek wa.me/628111 slot gacor', 'jenis' => 'izin'], 'Izin {nama_siswa}: {alasan}');

        expect($pesan)->toBe('Izin Ani: [teks disembunyikan]');
    });

    it('teks pengguna biasa tetap diteruskan', function () {
        $pesan = app(TemplatPesan::class)->render(KejadianWa::IzinBaru, ['nama_siswa' => 'Ani', 'alasan' => 'Acara keluarga'], 'Izin {nama_siswa}: {alasan}');

        expect($pesan)->toBe('Izin Ani: Acara keluarga');
    });

    it('satu nomor tidak bisa dibanjiri kode verifikasi dari banyak akun', function () {
        $d = siapkanIzin();
        aktifkanWa();
        Queue::fake();
        $layanan = app(VerifikasiNomor::class);

        for ($i = 0; $i < VerifikasiNomor::MAKS_KODE_PER_NOMOR_PER_JAM; $i++) {
            NotifikasiWa::query()->create([
                'kejadian' => 'verifikasi', 'target' => '6281234567801', 'pesan' => 'Kode 123456', 'status' => 'terkirim',
                'dijadwalkan_pada' => now(), 'kunci_unik' => 'uji-'.$i,
            ]);
        }

        expect(fn () => $layanan->kirimKode($d['userOrtuAni'], '081234567801'))->toThrow(ValidationException::class, 'Nomor ini sudah menerima beberapa kode');
    });
});

describe('header anti-injeksi', function () {
    it('melarang mesin pencari mengindeks dan membatasi sumber ke domain sendiri', function () {
        $r = $this->get(route('masuk'));
        $csp = $r->headers->get('Content-Security-Policy');

        expect($r->headers->get('X-Robots-Tag'))->toContain('noindex')
            ->and($csp)->toContain("default-src 'self'")->toContain("script-src 'self'")->toContain("frame-src 'none'")->toContain("connect-src 'self'")
            ->and($csp)->not->toContain('http://')->not->toContain('https://');
    });

    it('robots.txt melarang semua perayapan', function () {
        expect(File::get(public_path('robots.txt')))->toContain('Disallow: /');
    });

    it('CSP_KETAT=false mengembalikan CSP dasar', function () {
        config(['keamanan.csp_ketat' => false]);

        expect($this->get(route('masuk'))->headers->get('Content-Security-Policy'))->not->toContain("default-src 'self'");
    });
});

describe('pemeriksa berkas publik', function () {
    beforeEach(function () {
        $this->akar = sys_get_temp_dir().'/publik-uji-'.uniqid();
        File::ensureDirectoryExists($this->akar.'/build');
        File::put($this->akar.'/index.php', '<?php');
        File::put($this->akar.'/robots.txt', 'x');
        app()->usePublicPath($this->akar);
        $this->cek = fn () => app(PemeriksaKesehatan::class)->periksa()['berkas_publik'];
    });

    afterEach(fn () => File::deleteDirectory($this->akar));

    it('isi sah = ok', function () {
        expect(($this->cek)()['status'])->toBe('ok');
    });

    it('berkas asing di tingkat atas = peringatan', function () {
        File::put($this->akar.'/promo-slot.html', '<html>');

        expect(($this->cek)())->toMatchArray(['status' => 'peringatan'])->and(($this->cek)()['pesan'])->toContain('promo-slot.html');
    });

    it('skrip PHP tambahan, di mana pun, = gagal', function () {
        File::put($this->akar.'/build/x.php', '<?php');

        expect(($this->cek)())->toMatchArray(['status' => 'gagal'])->and(($this->cek)()['pesan'])->toContain('build/x.php');
    });
});
