<?php

namespace App\Services\Fonnte;

use App\Actions\Audit\CatatAudit;
use App\Services\PengaturanSekolah;
use Illuminate\Support\Carbon;

/** Pengaturan integrasi Fonnte (FR-17): token terenkripsi, jeda, jam kirim, dan kode negara. */
class PengaturanFonnte
{
    public const KUNCI_TOKEN = 'wa.token';

    public function __construct(private PengaturanSekolah $pengaturan, private CatatAudit $audit) {}

    public function token(): ?string
    {
        return $this->pengaturan->ambilRahasia(self::KUNCI_TOKEN);
    }

    public function adaToken(): bool
    {
        return $this->token() !== null;
    }

    /** Penanda token tersimpan: tidak pernah menampilkan token penuh. */
    public function tokenTersamar(): ?string
    {
        $token = $this->token();

        return $token === null ? null : '••••••••'.substr($token, -4);
    }

    public function aktif(): bool
    {
        return $this->pengaturan->boolean('wa.aktif', true);
    }

    /** Pesan baru hanya dikirim bila diaktifkan dan token tersedia. */
    public function siapKirim(): bool
    {
        return $this->aktif() && $this->adaToken();
    }

    public function wajibVerifikasi(): bool
    {
        return $this->pengaturan->boolean('wa.wajib_verifikasi', true);
    }

    public function kodeNegara(): string
    {
        $kode = preg_replace('/\D+/', '', (string) $this->pengaturan->ambil('wa.kode_negara', '62')) ?? '';

        return $kode === '' ? '62' : $kode;
    }

    /** @return array{0: int, 1: int} */
    public function jeda(): array
    {
        $min = max(0, $this->pengaturan->angka('wa.jeda_min', 5));
        $maks = max($min, $this->pengaturan->angka('wa.jeda_maks', 15));

        return [$min, $maks];
    }

    /** @return array{0: string, 1: string} format HH:MM */
    public function jamKirim(): array
    {
        return [
            $this->normalJam((string) $this->pengaturan->ambil('wa.jam_mulai', '06:00'), '06:00'),
            $this->normalJam((string) $this->pengaturan->ambil('wa.jam_selesai', '20:00'), '20:00'),
        ];
    }

    /** Jam (HH:MM) pengingat sesi belum terisi ke guru; bawaan 15:30. */
    public function jamPengingat(): string
    {
        return $this->normalJam((string) $this->pengaturan->ambil('wa.jam_pengingat', '15:30'), '15:30');
    }

    /** Jam (HH:MM) ringkasan jam kosong ke Kepala Sekolah dan Waka Kurikulum; bawaan 16:30. */
    public function jamRingkasan(): string
    {
        return $this->normalJam((string) $this->pengaturan->ambil('wa.jam_ringkasan', '16:30'), '16:30');
    }

    public function maksPercobaan(): int
    {
        return max(1, $this->pengaturan->angka('wa.maks_percobaan', 3));
    }

    public function dalamJamKirim(?Carbon $waktu = null): bool
    {
        $waktu ??= now();
        [$mulai, $selesai] = $this->jamKirim();
        $sekarang = $waktu->format('H:i');

        return $sekarang >= $mulai && $sekarang < $selesai;
    }

    /** Waktu terdekat (dari $waktu) yang berada dalam jam kirim. */
    public function waktuKirimBerikut(?Carbon $waktu = null): Carbon
    {
        $waktu = ($waktu ?? now())->copy();
        if ($this->dalamJamKirim($waktu)) {
            return $waktu;
        }

        [$mulai, $selesai] = $this->jamKirim();
        [$h, $m] = array_map('intval', explode(':', $mulai));
        $buka = $waktu->copy()->setTime($h, $m);

        if ($waktu->format('H:i') >= $selesai) {
            $buka->addDay();
        }

        return $buka;
    }

    /**
     * Simpan pengaturan dan catat perubahan ke audit log (tanpa nilai token).
     *
     * @param  array<string, string|int|bool|null>  $nilai  kunci tanpa awalan "wa."
     */
    public function simpan(array $nilai, ?string $tokenBaru = null, bool $hapusToken = false): void
    {
        $lama = [];
        $baru = [];

        foreach ($nilai as $kunci => $v) {
            $nilaiBaru = is_bool($v) ? ($v ? '1' : '0') : (string) $v;
            $lamaStr = $this->pengaturan->ambil('wa.'.$kunci);
            $lamaStr = is_bool($lamaStr) ? ($lamaStr ? '1' : '0') : (string) $lamaStr;
            if ($lamaStr !== $nilaiBaru) {
                $lama[$kunci] = $lamaStr;
                $baru[$kunci] = $nilaiBaru;
            }
            $this->pengaturan->simpan('wa.'.$kunci, $nilaiBaru);
        }

        if ($hapusToken) {
            $this->pengaturan->simpanRahasia(self::KUNCI_TOKEN, null);
            $baru['token'] = 'dihapus';
        } elseif ($tokenBaru !== null && trim($tokenBaru) !== '') {
            $this->pengaturan->simpanRahasia(self::KUNCI_TOKEN, trim($tokenBaru));
            $baru['token'] = 'diganti'; // nilai token tidak pernah dicatat
        }

        if ($baru !== []) {
            $this->audit->jalankan('wa.pengaturan', null, $lama, $baru);
        }
    }

    private function normalJam(string $nilai, string $bawaan): string
    {
        return preg_match('/^([01]\d|2[0-3]):[0-5]\d/', $nilai) === 1 ? substr($nilai, 0, 5) : $bawaan;
    }
}
