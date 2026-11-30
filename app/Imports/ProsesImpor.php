<?php

namespace App\Imports;

use App\Models\Impor;

/** Pemroses impor (Dapodik, jadwal CSV, ...): pratinjau tanpa menulis, atau terapkan. */
interface ProsesImpor
{
    /**
     * @return array{ringkasan: array<string, mixed>, masalah: list<array<string, mixed>>}
     */
    public function jalankan(Impor $impor, bool $terapkan): array;
}
