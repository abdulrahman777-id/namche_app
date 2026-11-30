<?php

namespace App\Jobs;

use App\Services\Fonnte\PengirimAntrean;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Memproses antrean notifikasi WhatsApp; satu proses saja pada satu waktu. */
class KirimNotifikasiWaJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 120;

    public int $uniqueFor = 120;

    public function handle(PengirimAntrean $pengirim): void
    {
        $pengirim->proses(50);
    }
}
