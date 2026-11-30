<?php

use App\Services\Fonnte\HasilKirim;
use App\Services\Fonnte\KlienFonnte;
use App\Services\Fonnte\NomorWa;
use App\Services\PengaturanSekolah;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

require_once __DIR__.'/DasarWa.php';

describe('normalisasi nomor WhatsApp', function () {
    it('mengubah berbagai format ke 62…', function (string $masukan, string $hasil) {
        expect(NomorWa::normalisasi($masukan))->toBe($hasil);
    })->with([
        ['081234567890', '6281234567890'],
        ['0812-3456-7890', '6281234567890'],
        ['+62 812 3456 7890', '6281234567890'],
        ['6281234567890', '6281234567890'],
        ['81234567890', '6281234567890'],
        ['(0812) 3456 7890', '6281234567890'],
        ['006281234567890', '6281234567890'],
    ]);

    it('menolak nomor yang tidak masuk akal', function (?string $masukan) {
        expect(NomorWa::normalisasi($masukan))->toBeNull();
    })->with([
        [null], [''], ['abc'], ['0812abc'], ['0211234567'], ['08123'], ['628123456789012345'], ['+1 202 555 0100'], ['0812; DROP TABLE'],
    ]);

    it('mendukung kode negara lain', function () {
        expect(NomorWa::normalisasi('0111234567', '60'))->toBe('60111234567')
            ->and(NomorWa::normalisasi('60111234567', '60'))->toBe('60111234567');
    });
});

describe('klien Fonnte', function () {
    it('mengirim dengan token tanpa Bearer, nomor penuh, dan countryCode 0', function () {
        aktifkanWa();

        $hasil = app(KlienFonnte::class)->kirim('6281234567890', 'Halo');

        expect($hasil->berhasil())->toBeTrue();
        Http::assertSent(fn (Request $r) => $r->url() === 'https://api.fonnte.com/send'
            && $r->method() === 'POST'
            && $r->header('Authorization') === [TOKEN_UJI]
            && $r['target'] === '6281234567890' && $r['message'] === 'Halo' && $r['countryCode'] === '0');
    });

    it('tidak memanggil API bila token belum diisi', function () {
        Http::fake();

        $hasil = app(KlienFonnte::class)->kirim('6281234567890', 'Halo');

        expect($hasil->jenis)->toBe(HasilKirim::TERTAHAN);
        Http::assertNothingSent();
    });

    it('menafsirkan respons gagal', function (array $respons, int $http, string $jenis) {
        aktifkanWa(['api.fonnte.com/send' => Http::response($respons, $http)]);

        expect(app(KlienFonnte::class)->kirim('6281234567890', 'Halo')->jenis)->toBe($jenis);
    })->with([
        'token salah (kata Fonnte sebenarnya)' => [['status' => false, 'reason' => 'invalid token'], 200, HasilKirim::TERTAHAN],
        'token salah' => [['status' => false, 'reason' => 'token invalid'], 200, HasilKirim::TERTAHAN],
        'kuota habis' => [['status' => false, 'reason' => 'insufficient quota'], 200, HasilKirim::TERTAHAN],
        'perangkat putus' => [['status' => false, 'reason' => 'device disconnected'], 200, HasilKirim::TERTAHAN],
        'target salah' => [['status' => false, 'reason' => 'target invalid'], 200, HasilKirim::GAGAL],
        'status huruf besar' => [['Status' => false, 'reason' => 'token invalid'], 200, HasilKirim::TERTAHAN],
        'alasan lain' => [['status' => false, 'reason' => 'input invalid'], 200, HasilKirim::ULANG],
        'server error' => [['x' => 1], 503, HasilKirim::ULANG],
        'terlalu banyak' => [['x' => 1], 429, HasilKirim::ULANG],
    ]);

    it('menganggap jaringan putus sebagai gagal sementara', function () {
        aktifkanWa(['api.fonnte.com/send' => fn () => throw new ConnectionException('timeout')]);

        expect(app(KlienFonnte::class)->kirim('6281234567890', 'Halo')->jenis)->toBe(HasilKirim::ULANG);
    });

    it('membaca status perangkat terhubung dan terputus', function () {
        aktifkanWa(['api.fonnte.com/device' => Http::response(['status' => true, 'device' => '6280000000000', 'device_status' => 'connect', 'package' => 'Reguler', 'quota' => '78', 'expired' => '18 November 2029'])]);
        $status = app(KlienFonnte::class)->statusPerangkat();
        expect($status['ok'])->toBeTrue()->and($status['terhubung'])->toBeTrue()->and($status['kuota'])->toBe('78');

        aktifkanWa(['api.fonnte.com/device' => Http::response(['status' => true, 'device_status' => 'disconnect'])]);
        $status = app(KlienFonnte::class)->statusPerangkat();
        expect($status['ok'])->toBeTrue()->and($status['terhubung'])->toBeFalse()->and($status['pesan'])->toContain('TERPUTUS');

        aktifkanWa(['api.fonnte.com/device' => Http::response(['status' => false, 'reason' => 'token invalid'])]);
        $status = app(KlienFonnte::class)->statusPerangkat();
        expect($status['ok'])->toBeFalse()->and($status['pesan'])->toContain('token invalid');
    });
});

describe('penyimpanan token', function () {
    it('menyimpan token terenkripsi, bukan teks asli', function () {
        aktifkanWa();

        $mentah = DB::table('pengaturan')->where('kunci', 'wa.token')->value('nilai');

        expect($mentah)->not->toContain(TOKEN_UJI)
            ->and(app(PengaturanSekolah::class)->ambilRahasia('wa.token'))->toBe(TOKEN_UJI);
    });

    it('menganggap token belum diisi bila tidak dapat didekripsi', function () {
        DB::table('pengaturan')->insert(['kunci' => 'wa.token', 'nilai' => 'bukan-hasil-enkripsi', 'created_at' => now(), 'updated_at' => now()]);

        expect(app(PengaturanSekolah::class)->ambilRahasia('wa.token'))->toBeNull();
    });
});
