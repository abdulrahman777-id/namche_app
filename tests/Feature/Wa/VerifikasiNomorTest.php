<?php

use App\Jobs\KirimNotifikasiWaJob;
use App\Livewire\Beranda;
use App\Livewire\VerifikasiWa;
use App\Models\AuditLog;
use App\Models\NotifikasiWa;
use App\Models\OrangTua;
use App\Models\VerifikasiWa as KodeVerifikasi;
use App\Services\Fonnte\PengirimAntrean;
use App\Services\Fonnte\VerifikasiNomor;
use App\Services\PengaturanSekolah;
use Database\Seeders\PeranDanIzinSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

require_once __DIR__.'/DasarWa.php';

beforeEach(function () {
    $this->seed(PeranDanIzinSeeder::class);
    $this->d = siapkanIzin();
    $this->ortu = $this->d['userOrtuAni'];
    $this->ibu = OrangTua::query()->where('siswa_id', $this->d['siswa']['Ani']->id)->first();
    $this->layanan = app(VerifikasiNomor::class);
    // Kode dari pesan antrean (tes tidak mengintip database hash; membaca pesan seperti orang tua membaca WhatsApp).
    $this->kodeTerkirim = fn () => preg_match('/\b(\d{6})\b/', NotifikasiWa::query()->where('kejadian', 'verifikasi')->latest('id')->value('pesan'), $m) ? $m[1] : null;
});

afterEach(fn () => Carbon::setTestNow());

describe('mengirim dan memeriksa kode', function () {
    beforeEach(function () {
        aktifkanWa();
        Queue::fake();
    });

    it('mengirim kode 6 digit ke nomor ternormalisasi dan memicu worker', function () {
        $this->layanan->kirimKode($this->ortu, '0812-3456-7801');

        $pesan = NotifikasiWa::query()->where('kejadian', 'verifikasi')->first();
        expect($pesan->target)->toBe('6281234567801')->and(($this->kodeTerkirim)())->toMatch('/^\d{6}$/');
        Queue::assertPushed(KirimNotifikasiWaJob::class);
    });

    it('menyimpan kode sebagai hash, bukan teks asli', function () {
        $this->layanan->kirimKode($this->ortu, '081234567801');
        $kode = ($this->kodeTerkirim)();

        $baris = KodeVerifikasi::query()->first();
        expect($baris->kode_hash)->not->toBe($kode)->and(strlen($baris->kode_hash))->toBe(64);
    });

    it('kode benar menandai nomor terverifikasi pada baris ibu dan mencatat audit tanpa kode', function () {
        OrangTua::query()->create(['siswa_id' => $this->d['siswa']['Ani']->id, 'user_id' => $this->ortu->id, 'hubungan' => 'ayah', 'nama' => 'Ayah Ani']);
        $this->layanan->kirimKode($this->ortu, '081234567801');

        $this->layanan->periksaKode($this->ortu, ' '.($this->kodeTerkirim)().' ');

        $this->ibu->refresh();
        expect($this->ibu->no_wa)->toBe('6281234567801')->and($this->ibu->no_wa_terverifikasi_pada)->not->toBeNull()
            ->and(OrangTua::query()->where('hubungan', 'ayah')->value('no_wa'))->toBeNull()
            ->and($this->layanan->terverifikasi($this->ortu))->toBeTrue()
            ->and(KodeVerifikasi::count())->toBe(0);

        $audit = AuditLog::query()->where('aksi', 'wa.verifikasi')->first();
        expect($audit)->not->toBeNull()->and(json_encode($audit->nilai_baru))->not->toContain('6281234567801');
    });

    it('kode salah ditolak dan dikunci setelah 5 kali', function () {
        $this->layanan->kirimKode($this->ortu, '081234567801');
        $benar = ($this->kodeTerkirim)();
        $salah = $benar === '000000' ? '111111' : '000000';

        foreach (range(1, 5) as $i) {
            expect(fn () => $this->layanan->periksaKode($this->ortu, $salah))->toThrow(ValidationException::class, 'Kode salah.');
        }
        expect(fn () => $this->layanan->periksaKode($this->ortu, $benar))->toThrow(ValidationException::class, 'Terlalu banyak')
            ->and($this->layanan->terverifikasi($this->ortu))->toBeFalse();
    });

    it('kode kedaluwarsa setelah 10 menit', function () {
        $this->layanan->kirimKode($this->ortu, '081234567801');
        $kode = ($this->kodeTerkirim)();

        waktuUji(SENIN_UJI, '08:11:00');

        expect(fn () => $this->layanan->periksaKode($this->ortu, $kode))->toThrow(ValidationException::class, 'kedaluwarsa');
    });

    it('hanya kode terbaru yang berlaku', function () {
        $this->layanan->kirimKode($this->ortu, '081234567801');

        waktuUji(SENIN_UJI, '08:02:00');
        $this->layanan->kirimKode($this->ortu, '081234567801');
        $baru = ($this->kodeTerkirim)();

        expect(KodeVerifikasi::query()->where('kedaluwarsa_pada', '>', now())->count())->toBe(1);

        $this->layanan->periksaKode($this->ortu, $baru);
        expect($this->layanan->terverifikasi($this->ortu))->toBeTrue();
    });

    it('membatasi permintaan: jeda 1 menit dan maksimal 5 per jam', function () {
        $this->layanan->kirimKode($this->ortu, '081234567801');
        expect(fn () => $this->layanan->kirimKode($this->ortu, '081234567801'))->toThrow(ValidationException::class, 'satu menit');

        foreach ([2, 4, 6, 8] as $i) {
            waktuUji(SENIN_UJI, "08:0{$i}:00");
            $this->layanan->kirimKode($this->ortu, '081234567801');
        }
        waktuUji(SENIN_UJI, '08:10:00');
        expect(fn () => $this->layanan->kirimKode($this->ortu, '081234567801'))->toThrow(ValidationException::class, 'Terlalu banyak');
    });

    it('menolak nomor tidak valid dan akun yang bukan orang tua', function () {
        expect(fn () => $this->layanan->kirimKode($this->ortu, '12345'))->toThrow(ValidationException::class, 'tidak valid')
            ->and(fn () => $this->layanan->kirimKode($this->d['userBudi'], '081234567801'))->toThrow(ValidationException::class, 'belum terhubung');
    });

    it('menolak bila layanan belum aktif (tanpa token)', function () {
        DB::table('pengaturan')->where('kunci', 'wa.token')->delete();
        app(PengaturanSekolah::class)->lupakan();

        expect(fn () => $this->layanan->kirimKode($this->ortu, '081234567801'))->toThrow(ValidationException::class, 'belum aktif')
            ->and(NotifikasiWa::count())->toBe(0);
    });

    it('kode terkirim lewat worker dengan teks yang memuat kode', function () {
        $this->layanan->kirimKode($this->ortu, '081234567801');
        $kode = ($this->kodeTerkirim)();

        app(PengirimAntrean::class)->gunakanTidur(fn () => null)->proses();

        expect(permintaanKirim())->toHaveCount(1)->and(permintaanKirim()[0]['message'])->toContain($kode)
            ->and(permintaanKirim()[0]['target'])->toBe('6281234567801');
    });
});

describe('wajib verifikasi saat login pertama', function () {
    it('orang tua belum terverifikasi dialihkan ke halaman verifikasi saat integrasi siap', function () {
        aktifkanWa();

        $this->actingAs($this->ortu)->get(route('beranda'))->assertRedirect(route('verifikasi.wa'));
        $this->actingAs($this->ortu)->get(route('izin'))->assertRedirect(route('verifikasi.wa'));
        $this->actingAs($this->ortu)->get(route('verifikasi.wa'))->assertOk();
    });

    it('tidak mengunci orang tua bila token belum diisi atau pengiriman nonaktif', function () {
        $this->actingAs($this->ortu)->get(route('beranda'))->assertOk();

        aktifkanWa();
        app(PengaturanSekolah::class)->simpan('wa.aktif', '0');
        $this->actingAs($this->ortu)->get(route('beranda'))->assertOk();
    });

    it('admin dapat mematikan kewajiban verifikasi', function () {
        aktifkanWa();
        app(PengaturanSekolah::class)->simpan('wa.wajib_verifikasi', '0');

        $this->actingAs($this->ortu)->get(route('beranda'))->assertOk();
    });

    it('orang tua yang sudah terverifikasi tidak dialihkan, dan guru/siswa tidak terpengaruh', function () {
        aktifkanWa();
        verifikasiOrangTua($this->ibu);

        $this->actingAs($this->ortu)->get(route('beranda'))->assertOk();
        $this->actingAs($this->d['userBudi'])->get(route('beranda'))->assertOk();
        $this->actingAs($this->d['userAni'])->get(route('beranda'))->assertOk();
    });

    it('halaman ganti password dan keluar tetap dapat dibuka', function () {
        aktifkanWa();

        $this->actingAs($this->ortu)->get(route('password.ganti'))->assertOk();
        $this->actingAs($this->ortu)->post(route('keluar'))->assertRedirect(route('masuk'));
    });
});

describe('halaman verifikasi', function () {
    beforeEach(function () {
        aktifkanWa();
        Queue::fake();
    });

    it('alur lengkap: isi nomor, terima kode, verifikasi, kembali ke beranda', function () {
        $this->actingAs($this->ortu);

        $komponen = Livewire::test(VerifikasiWa::class)
            ->set('nomor', '081234567801')->call('kirimKode')
            ->assertSet('tahap', 'kode')->assertHasNoErrors();

        $komponen->set('kode', ($this->kodeTerkirim)())->call('periksa')->assertRedirect(route('beranda'));

        expect($this->layanan->terverifikasi($this->ortu))->toBeTrue();
        $this->get(route('beranda'))->assertOk();
    });

    it('menampilkan galat bila nomor tidak valid atau kode salah', function () {
        $this->actingAs($this->ortu);

        Livewire::test(VerifikasiWa::class)->set('nomor', 'abc')->call('kirimKode')->assertHasErrors(['nomor']);

        Livewire::test(VerifikasiWa::class)->set('nomor', '081234567801')->call('kirimKode')
            ->set('kode', '000000')->call('periksa')->assertHasErrors(['kode']);
    });

    it('hanya orang tua yang boleh membuka halaman', function () {
        $this->actingAs($this->d['userBudi'])->get(route('verifikasi.wa'))->assertForbidden();
    });

    it('mengisi nomor tersimpan dan menandai status terverifikasi', function () {
        verifikasiOrangTua($this->ibu, '081234567801');
        $this->actingAs($this->ortu);

        Livewire::test(VerifikasiWa::class)->assertSet('nomor', '6281234567801')->assertSee('sudah terverifikasi');
    });

    it('beranda orang tua menandai nomor belum terverifikasi', function () {
        app(PengaturanSekolah::class)->simpan('wa.wajib_verifikasi', '0'); // agar tidak dialihkan
        $this->actingAs($this->ortu);

        Livewire::test(Beranda::class)->assertSee('Nomor WhatsApp')->assertSee('Belum diverifikasi');

        verifikasiOrangTua($this->ibu);
        Livewire::test(Beranda::class)->assertSee('Nomor WhatsApp')->assertDontSee('Belum diverifikasi');
    });
});
