<?php

namespace App\Jobs;

use App\Actions\Sesi\BentukSesiHarian;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Dijalankan scheduler setiap pagi: membentuk sesi untuk hari ini (dan besok sebagai cadangan). */
class BentukSesiHarianJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public function handle(BentukSesiHarian $bentuk): void
    {
        $bentuk->jalankan(now());
        $bentuk->jalankan(now()->addDay());
    }
}
