<?php

namespace App\Services;

use App\Models\Pengaturan;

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

    public function simpan(string $kunci, string|int|null $nilai): void
    {
        Pengaturan::query()->updateOrCreate(['kunci' => $kunci], ['nilai' => $nilai === null ? null : (string) $nilai]);
        $this->cache = null;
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
