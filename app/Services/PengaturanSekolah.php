<?php

namespace App\Services;

use App\Models\Pengaturan;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/** Membaca/menyimpan pengaturan sekolah; nilai di tabel `pengaturan` menimpa nilai bawaan config/sekolah.php. */
class PengaturanSekolah
{
    /** @var array<string, string|null>|null */
    private ?array $cache = null;

    public function ambil(string $kunci, mixed $bawaan = null): mixed
    {
        $semua = $this->semua();

        if (array_key_exists($kunci, $semua) && $semua[$kunci] !== null && $semua[$kunci] !== '') {
            return $semua[$kunci];
        }

        return config('sekolah.'.$kunci, $bawaan);
    }

    public function angka(string $kunci, int $bawaan = 0): int
    {
        return (int) $this->ambil($kunci, $bawaan);
    }

    public function boolean(string $kunci, bool $bawaan = false): bool
    {
        return filter_var($this->ambil($kunci, $bawaan), FILTER_VALIDATE_BOOLEAN);
    }

    public function simpan(string $kunci, string|int|null $nilai): void
    {
        Pengaturan::query()->updateOrCreate(['kunci' => $kunci], ['nilai' => $nilai === null ? null : (string) $nilai]);
        $this->cache = null;
    }

    /** Rahasia (mis. token) disimpan terenkripsi dengan APP_KEY; null/kosong menghapusnya. */
    public function simpanRahasia(string $kunci, ?string $nilai): void
    {
        $this->simpan($kunci, $nilai === null || $nilai === '' ? null : Crypt::encryptString($nilai));
    }

    public function ambilRahasia(string $kunci): ?string
    {
        $tersimpan = $this->semua()[$kunci] ?? null;
        if ($tersimpan === null || $tersimpan === '') {
            return null;
        }

        try {
            return Crypt::decryptString($tersimpan);
        } catch (DecryptException) {
            return null; // APP_KEY berubah atau data rusak: anggap belum diisi.
        }
    }

    /** Buang cache bacaan (dipanggil saat tabel pengaturan berubah di luar service ini). */
    public function lupakan(): void
    {
        $this->cache = null;
    }

    /** @return array<string, string|null> */
    private function semua(): array
    {
        return $this->cache ??= Pengaturan::query()->pluck('nilai', 'kunci')->all();
    }
}
