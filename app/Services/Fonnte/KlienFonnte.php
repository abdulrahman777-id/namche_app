<?php

namespace App\Services\Fonnte;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Klien API Fonnte (https://docs.fonnte.com): POST /send dan POST /device.
 * Header Authorization berisi token apa adanya (tanpa "Bearer"). Nomor dinormalisasi sendiri
 * sehingga countryCode "0" dipakai agar Fonnte tidak mengubah target.
 */
class KlienFonnte
{
    public const URL = 'https://api.fonnte.com';

    public function __construct(private PengaturanFonnte $pengaturan) {}

    public function kirim(string $target, string $pesan): HasilKirim
    {
        $token = $this->pengaturan->token();
        if ($token === null) {
            return new HasilKirim(HasilKirim::TERTAHAN, '', 'Token Fonnte belum diisi.');
        }

        try {
            $respons = Http::withHeaders(['Authorization' => $token])
                ->connectTimeout(5)->timeout(20)->asForm()
                ->post(self::URL.'/send', [
                    'target' => $target,
                    'message' => $pesan,
                    'countryCode' => '0',
                    // Gagal cepat bila perangkat putus, bukan menumpuk di antrean Fonnte.
                    'connectOnly' => 'true',
                ]);
        } catch (ConnectionException $e) {
            return new HasilKirim(HasilKirim::ULANG, '', 'Tidak dapat menghubungi Fonnte: '.$e->getMessage());
        }

        return $this->tafsirkan($respons);
    }

    /**
     * Status perangkat untuk tombol "Cek status perangkat".
     *
     * @return array{ok: bool, terhubung: bool, pesan: string, perangkat: ?string, paket: ?string, kuota: ?string, kedaluwarsa: ?string}
     */
    public function statusPerangkat(): array
    {
        $kosong = ['ok' => false, 'terhubung' => false, 'perangkat' => null, 'paket' => null, 'kuota' => null, 'kedaluwarsa' => null];

        $token = $this->pengaturan->token();
        if ($token === null) {
            return $kosong + ['pesan' => 'Token Fonnte belum diisi.'];
        }

        try {
            $respons = Http::withHeaders(['Authorization' => $token])->connectTimeout(5)->timeout(20)->asForm()->post(self::URL.'/device');
        } catch (ConnectionException $e) {
            return $kosong + ['pesan' => 'Tidak dapat menghubungi Fonnte: '.$e->getMessage()];
        }

        $data = $respons->json();
        if (! is_array($data) || ! $this->berstatusTrue($data)) {
            $alasan = is_array($data) ? (string) ($data['reason'] ?? 'respons tidak dikenal') : 'respons tidak dikenal (HTTP '.$respons->status().')';

            return $kosong + ['pesan' => 'Fonnte menolak: '.$alasan.'.'];
        }

        $terhubung = ($data['device_status'] ?? '') === 'connect';

        return [
            'ok' => true,
            'terhubung' => $terhubung,
            'pesan' => $terhubung ? 'Perangkat terhubung.' : 'Perangkat TERPUTUS. Hubungkan ulang nomor di dasbor Fonnte.',
            'perangkat' => isset($data['device']) ? (string) $data['device'] : null,
            'paket' => isset($data['package']) ? (string) $data['package'] : null,
            'kuota' => isset($data['quota']) ? (string) $data['quota'] : null,
            'kedaluwarsa' => isset($data['expired']) ? (string) $data['expired'] : null,
        ];
    }

    private function tafsirkan(Response $respons): HasilKirim
    {
        $mentah = mb_substr($respons->body(), 0, 2000);

        if ($respons->serverError() || $respons->status() === 429) {
            return new HasilKirim(HasilKirim::ULANG, $mentah, 'Fonnte sementara bermasalah (HTTP '.$respons->status().').');
        }

        $data = $respons->json();
        if (! is_array($data)) {
            return new HasilKirim(HasilKirim::ULANG, $mentah, 'Respons Fonnte tidak dapat dibaca (HTTP '.$respons->status().').');
        }

        if ($this->berstatusTrue($data)) {
            return new HasilKirim(HasilKirim::BERHASIL, $mentah);
        }

        $alasan = (string) ($data['reason'] ?? 'tanpa alasan');
        $kecil = strtolower($alasan);

        // Alasan resmi: token invalid, insufficient quota, target invalid, input invalid, dll.
        $jenis = match (true) {
            str_contains($kecil, 'token') || str_contains($kecil, 'quota') || str_contains($kecil, 'disconnect')
                || str_contains($kecil, 'device') || str_contains($kecil, 'expired') => HasilKirim::TERTAHAN,
            str_contains($kecil, 'target invalid') => HasilKirim::GAGAL,
            default => HasilKirim::ULANG,
        };

        return new HasilKirim($jenis, $mentah, $alasan);
    }

    /** Fonnte kadang menulis "Status" dan kadang "status". @param  array<mixed>  $data */
    private function berstatusTrue(array $data): bool
    {
        return ($data['status'] ?? $data['Status'] ?? false) === true;
    }
}
