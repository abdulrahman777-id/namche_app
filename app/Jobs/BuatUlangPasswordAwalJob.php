<?php

namespace App\Jobs;

use App\Actions\Akun\BuatUlangPasswordAwal;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Membuat ulang password awal banyak akun (hash bcrypt per akun lambat): dikerjakan di antrean. */
class BuatUlangPasswordAwalJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 1800;

    public int $tries = 1;

    public function __construct(public ?string $kelompok = null, public ?int $pelakuId = null) {}

    public function handle(BuatUlangPasswordAwal $aksi): void
    {
        $aksi->jalankan($this->kelompok, $this->pelakuId);
    }
}
