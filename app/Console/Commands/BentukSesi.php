<?php

namespace App\Console\Commands;

use App\Actions\Sesi\BentukSesiHarian;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class BentukSesi extends Command
{
    protected $signature = 'sesi:bentuk {tanggal? : Tanggal (Y-m-d), bawaan hari ini} {--hari=1 : Jumlah hari berturut-turut yang dibentuk}';

    protected $description = 'Bentuk sesi pembelajaran dari jadwal pelajaran (idempoten)';

    public function handle(BentukSesiHarian $bentuk): int
    {
        $mulai = Carbon::parse($this->argument('tanggal') ?? now())->startOfDay();
        $jumlahHari = max(1, (int) $this->option('hari'));
        $total = 0;

        for ($i = 0; $i < $jumlahHari; $i++) {
            $tanggal = $mulai->copy()->addDays($i);
            $dibuat = $bentuk->jalankan($tanggal);
            $total += $dibuat;
            $this->line($tanggal->toDateString().': '.$dibuat.' sesi dibuat');
        }

        $this->info("Selesai. Total {$total} sesi baru.");

        return self::SUCCESS;
    }
}
