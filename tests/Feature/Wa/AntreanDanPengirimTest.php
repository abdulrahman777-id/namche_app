<?php

use App\Enums\KejadianWa;
use App\Enums\StatusNotifikasi;
use App\Jobs\KirimNotifikasiWaJob;
use App\Models\AuditLog;
use App\Models\NotifikasiWa;
use App\Models\OrangTua;
use App\Models\TemplatWa;
use App\Services\Fonnte\AntreanWa;
use App\Services\Fonnte\PengirimAntrean;
use App\Services\PengaturanSekolah;
use Database\Seeders\PeranDanIzinSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;

require_once __DIR__.'/DasarWa.php';

beforeEach(function () {
    $this->seed(PeranDanIzinSeeder::class);
    waktuUji();
    $this->antre = fn (string $nomor = '081234567890', array $data = [], ?string $kunci = null, KejadianWa $k = KejadianWa::Alpa) => app(AntreanWa::class)
        ->antre($k, $nomor, $data + ['nama_siswa' => 'Ani', 'kelas' => 'X E-1', 'tanggal' => '07-12-2026', 'jam' => 1, 'mapel' => 'Matematika'], null, null, $kunci);
    $this->jeda = [];
    $this->pengirim = fn () => app(PengirimAntrean::class)->gunakanTidur(function (int $ms) {
        $this->jeda[] = $ms;
    });
});

afterEach(fn () => Carbon::setTestNow());

describe('antrean', function () {
    it('memasukkan pesan menunggu dengan nomor 62… dan templat terisi', function () {
        $pesan = ($this->antre)('0812-3456-7890');

        expect($pesan->status)->toBe(StatusNotifikasi::Menunggu)
            ->and($pesan->target)->toBe('6281234567890')
            ->and($pesan->pesan)->toContain('Ani')->toContain('X E-1')->toContain('07-12-2026')->toContain('Matematika')->toContain('ALPA')
            ->and($pesan->percobaan)->toBe(0)
            ->and($pesan->dijadwalkan_pada->toDateTimeString())->toBe('2026-12-07 08:00:00');
    });

    it('tidak mengantre bila global nonaktif, kejadian dimatikan, atau nomor tidak valid', function () {
        expect(($this->antre)('bukan nomor'))->toBeNull();

        TemplatWa::query()->create(['kejadian' => 'alpa', 'isi' => 'x', 'aktif' => false]);
        expect(($this->antre)())->toBeNull();

        TemplatWa::query()->delete();
        app(PengaturanSekolah::class)->simpan('wa.aktif', '0');
        expect(($this->antre)())->toBeNull()->and(NotifikasiWa::count())->toBe(0);
    });

    it('kode verifikasi tidak dapat dimatikan', function () {
        TemplatWa::query()->create(['kejadian' => 'verifikasi', 'isi' => 'Kode {kode}', 'aktif' => false]);

        expect(($this->antre)('081234567890', ['kode' => '123456'], null, KejadianWa::Verifikasi))->not->toBeNull();
    });

    it('mencegah pesan ganda dengan kunci unik per nomor', function () {
        expect(($this->antre)('081234567890', [], 'alpa:1:2026-12-07'))->not->toBeNull()
            ->and(($this->antre)('081234567890', [], 'alpa:1:2026-12-07'))->toBeNull()
            ->and(($this->antre)('081234567891', [], 'alpa:1:2026-12-07'))->not->toBeNull()
            ->and(NotifikasiWa::count())->toBe(2);
    });

    it('membersihkan data masukan pengguna pada pesan', function () {
        $pesan = ($this->antre)('081234567890', ['nama_siswa' => "Ani\x00\x07 {kode}", 'mapel' => str_repeat('x', 500)]);

        expect($pesan->pesan)->not->toContain("\x00")->not->toContain("\x07")->and(mb_strlen($pesan->pesan))->toBeLessThan(900);
    });

    it('placeholder tak dikenal pada templat dikosongkan, bukan dibocorkan', function () {
        TemplatWa::query()->create(['kejadian' => 'alpa', 'isi' => 'Halo {nama_siswa} {rahasia}', 'aktif' => true]);

        expect(($this->antre)()->pesan)->toBe('Halo Ani');
    });
});

describe('pengiriman', function () {
    beforeEach(fn () => aktifkanWa());

    it('mengirim pesan jatuh tempo dan mencatat respons Fonnte', function () {
        $a = ($this->antre)('081234567890');
        $b = ($this->antre)('081234567891');

        $hasil = ($this->pengirim)()->proses();

        expect($hasil['terkirim'])->toBe(2)
            ->and($a->fresh()->status)->toBe(StatusNotifikasi::Terkirim)
            ->and($a->fresh()->percobaan)->toBe(1)
            ->and($a->fresh()->terkirim_pada)->not->toBeNull()
            ->and($a->fresh()->respons)->toContain('success')
            ->and($b->fresh()->status)->toBe(StatusNotifikasi::Terkirim)
            ->and(permintaanKirim())->toHaveCount(2);
    });

    it('memberi jeda acak 5–15 detik antar pesan, tanpa jeda sebelum pesan pertama', function () {
        foreach (range(1, 4) as $i) {
            ($this->antre)('0812345678'.$i.'0');
        }

        ($this->pengirim)()->proses();

        expect($this->jeda)->toHaveCount(3)
            ->and(collect($this->jeda)->every(fn ($ms) => $ms >= 5000 && $ms <= 15000))->toBeTrue();
    });

    it('mengikuti rentang jeda dari pengaturan', function () {
        app(PengaturanSekolah::class)->simpan('wa.jeda_min', '1');
        app(PengaturanSekolah::class)->simpan('wa.jeda_maks', '2');
        ($this->antre)('081234567890');
        ($this->antre)('081234567891');

        ($this->pengirim)()->proses();

        expect($this->jeda[0])->toBeGreaterThanOrEqual(1000)->toBeLessThanOrEqual(2000);
    });

    it('tidak mengirim pesan yang belum jatuh tempo', function () {
        ($this->antre)('081234567890')->update(['dijadwalkan_pada' => now()->addHour()]);

        expect(($this->pengirim)()->proses()['terkirim'])->toBe(0)->and(permintaanKirim())->toBeEmpty();
    });

    it('tanpa token pesan tetap menunggu dan tidak ada panggilan jaringan', function () {
        DB::table('pengaturan')->where('kunci', 'wa.token')->delete();
        app(PengaturanSekolah::class)->lupakan();
        $pesan = ($this->antre)();

        expect(($this->pengirim)()->proses()['terkirim'])->toBe(0)
            ->and($pesan->fresh()->status)->toBe(StatusNotifikasi::Menunggu)
            ->and(permintaanKirim())->toBeEmpty();
    });

    it('menahan pesan di luar jam kirim kecuali kode verifikasi', function () {
        waktuUji(SENIN_UJI, '22:30:00');
        $biasa = ($this->antre)('081234567890');
        $kode = ($this->antre)('081234567891', ['kode' => '123456'], null, KejadianWa::Verifikasi);

        $hasil = ($this->pengirim)()->proses();

        expect($hasil['terkirim'])->toBe(1)
            ->and($kode->fresh()->status)->toBe(StatusNotifikasi::Terkirim)
            ->and($biasa->fresh()->status)->toBe(StatusNotifikasi::Menunggu);

        waktuUji('2026-12-08', '06:00:00');
        expect(($this->pengirim)()->proses()['terkirim'])->toBe(1);
    });

    it('batas jam kirim memakai pengaturan', function () {
        app(PengaturanSekolah::class)->simpan('wa.jam_mulai', '09:00');
        ($this->antre)();

        expect(($this->pengirim)()->proses()['terkirim'])->toBe(0); // 08:00 < 09:00

        waktuUji(SENIN_UJI, '09:00:00');
        expect(($this->pengirim)()->proses()['terkirim'])->toBe(1);
    });

    it('kode verifikasi didahulukan dari pesan lain dan tanpa jeda', function () {
        $biasa = ($this->antre)('081234567890');
        $kode = ($this->antre)('081234567891', ['kode' => '123456'], null, KejadianWa::Verifikasi);

        ($this->pengirim)()->proses();

        expect(permintaanKirim()[0]['target'])->toBe('6281234567891')
            ->and($this->jeda)->toHaveCount(1); // jeda hanya sebelum pesan biasa kedua
    });

    it('gagal sementara dicoba ulang dengan jeda bertahap lalu ditandai gagal', function () {
        aktifkanWa(['api.fonnte.com/send' => Http::response(['status' => false, 'reason' => 'input invalid'])]);
        $pesan = ($this->antre)();

        ($this->pengirim)()->proses();
        $pesan->refresh();
        expect($pesan->status)->toBe(StatusNotifikasi::Menunggu)->and($pesan->percobaan)->toBe(1)
            ->and($pesan->dijadwalkan_pada->toDateTimeString())->toBe('2026-12-07 08:05:00')
            ->and($pesan->respons)->toContain('input invalid');

        // Belum jatuh tempo: tidak dikirim lagi.
        expect(($this->pengirim)()->proses()['terkirim'] + ($this->pengirim)()->proses()['gagal'])->toBe(0);

        waktuUji(SENIN_UJI, '08:06:00');
        ($this->pengirim)()->proses();
        expect($pesan->fresh()->percobaan)->toBe(2)->and($pesan->fresh()->dijadwalkan_pada->toDateTimeString())->toBe('2026-12-07 08:21:00');

        waktuUji(SENIN_UJI, '08:30:00');
        $hasil = ($this->pengirim)()->proses();
        expect($hasil['gagal'])->toBe(1)->and($pesan->fresh()->status)->toBe(StatusNotifikasi::Gagal)->and($pesan->fresh()->percobaan)->toBe(3);
    });

    it('nomor tidak valid menurut Fonnte langsung gagal tanpa coba ulang', function () {
        aktifkanWa(['api.fonnte.com/send' => Http::response(['status' => false, 'reason' => 'target invalid'])]);
        $pesan = ($this->antre)();

        ($this->pengirim)()->proses();

        expect($pesan->fresh()->status)->toBe(StatusNotifikasi::Gagal)->and($pesan->fresh()->percobaan)->toBe(1);
    });

    it('masalah token atau perangkat menahan pesan tanpa menghabiskan percobaan dan menghentikan putaran', function () {
        aktifkanWa(['api.fonnte.com/send' => Http::response(['status' => false, 'reason' => 'token invalid'])]);
        $semua = [($this->antre)('081234567890'), ($this->antre)('081234567891'), ($this->antre)('081234567892')];

        $hasil = ($this->pengirim)()->proses();

        expect($hasil['tertahan'])->toBeTrue()
            ->and(permintaanKirim())->toHaveCount(1)
            ->and($semua[0]->fresh()->status)->toBe(StatusNotifikasi::Menunggu)
            ->and($semua[0]->fresh()->percobaan)->toBe(0)
            ->and($semua[0]->fresh()->dijadwalkan_pada->toDateTimeString())->toBe('2026-12-07 08:15:00')
            ->and($semua[1]->fresh()->status)->toBe(StatusNotifikasi::Menunggu);
    });

    it('batas percobaan mengikuti pengaturan', function () {
        app(PengaturanSekolah::class)->simpan('wa.maks_percobaan', '1');
        aktifkanWa(['api.fonnte.com/send' => Http::response(['status' => false, 'reason' => 'input invalid'])]);
        $pesan = ($this->antre)();

        ($this->pengirim)()->proses();

        expect($pesan->fresh()->status)->toBe(StatusNotifikasi::Gagal);
    });

    it('tidak mengirim ganda pesan yang sedang dikirim proses lain, dan memulihkan yang basi', function () {
        $sedang = ($this->antre)('081234567890');
        $sedang->update(['status' => StatusNotifikasi::Mengirim]);

        expect(($this->pengirim)()->proses()['terkirim'])->toBe(0)->and(permintaanKirim())->toBeEmpty();

        $sedang->forceFill(['updated_at' => now()->subMinutes(11)])->saveQuietly();
        expect(($this->pengirim)()->proses()['terkirim'])->toBe(1);
    });

    it('admin mengirim ulang pesan gagal dan tindakan itu tercatat di audit log', function () {
        $pesan = ($this->antre)();
        $pesan->update(['status' => StatusNotifikasi::Gagal, 'percobaan' => 3]);

        expect(app(PengirimAntrean::class)->kirimUlang($pesan))->toBeTrue();
        $pesan->refresh();

        expect($pesan->status)->toBe(StatusNotifikasi::Menunggu)->and($pesan->percobaan)->toBe(0)
            ->and(AuditLog::query()->where('aksi', 'wa.kirim_ulang')->exists())->toBeTrue()
            ->and(app(PengirimAntrean::class)->kirimUlang($pesan))->toBeFalse(); // bukan gagal lagi
    });

    it('job memproses antrean dan terdaftar di scheduler tiap menit', function () {
        $pesan = ($this->antre)();

        (new KirimNotifikasiWaJob)->handle(($this->pengirim)());
        expect($pesan->fresh()->status)->toBe(StatusNotifikasi::Terkirim);

        Artisan::call('schedule:list');
        expect(Artisan::output())->toContain('kirim-notifikasi-wa');
    });
});

describe('nomor orang tua', function () {
    it('hanya nomor terverifikasi yang menjadi tujuan, tanpa duplikat', function () {
        $d = siapkanIzin();
        $ani = $d['siswa']['Ani'];
        OrangTua::query()->create(['siswa_id' => $ani->id, 'user_id' => $d['userOrtuAni']->id, 'hubungan' => 'ayah', 'nama' => 'Ayah Ani']);
        OrangTua::query()->create(['siswa_id' => $ani->id, 'hubungan' => 'wali', 'nama' => 'Wali Ani']);

        $ibu = OrangTua::query()->where('siswa_id', $ani->id)->where('hubungan', 'ibu')->first();
        expect(app(AntreanWa::class)->nomorOrangTua([$ani->id]))->toBe([]); // belum ada yang terverifikasi

        verifikasiOrangTua($ibu, '081234567801');
        OrangTua::query()->where('hubungan', 'ayah')->first()->update(['no_wa' => '081234567802']); // belum terverifikasi
        verifikasiOrangTua(OrangTua::query()->where('hubungan', 'wali')->first(), '+62 812-3456-7801'); // nomor sama dengan ibu

        expect(app(AntreanWa::class)->nomorOrangTua([$ani->id]))->toBe([$ani->id => ['6281234567801']]);
    });

    it('mengganti nomor membatalkan verifikasi kecuali status ditetapkan bersamaan', function () {
        $d = siapkanIzin();
        $ibu = OrangTua::query()->where('siswa_id', $d['siswa']['Ani']->id)->first();
        verifikasiOrangTua($ibu, '081234567801');
        expect($ibu->fresh()->no_wa)->toBe('6281234567801')->and($ibu->fresh()->no_wa_terverifikasi_pada)->not->toBeNull();

        $ibu->fresh()->update(['no_wa' => '081234567999']);
        expect($ibu->fresh()->no_wa)->toBe('6281234567999')->and($ibu->fresh()->no_wa_terverifikasi_pada)->toBeNull();

        $ibu->fresh()->update(['no_wa' => '081234567888', 'no_wa_terverifikasi_pada' => now()]);
        expect($ibu->fresh()->no_wa_terverifikasi_pada)->not->toBeNull();

        $ibu->fresh()->update(['nama' => 'Ibu Baru']); // perubahan lain tidak memengaruhi
        expect($ibu->fresh()->no_wa_terverifikasi_pada)->not->toBeNull();
    });
});
