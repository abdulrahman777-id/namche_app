<?php

namespace App\Services\Modul;

/** Satu modul aplikasi, didefinisikan di kode. */
final class DefinisiModul
{
    /**
     * @param  list<string>  $peranOtomatis  role yang otomatis memakai modul ('*' = semua pengguna)
     * @param  bool  $bisaDitugaskan  modul dapat ditugaskan per pengguna lewat Akun → Atur modul
     * @param  string|null  $peran  role yang ikut diberikan saat modul ditugaskan (satu role per modul)
     */
    public function __construct(
        public readonly string $kunci,
        public readonly string $nama,
        public readonly string $deskripsi,
        public readonly array $peranOtomatis = ['*'],
        public readonly bool $bisaDitugaskan = false,
        public readonly ?string $peran = null,
    ) {}
}
