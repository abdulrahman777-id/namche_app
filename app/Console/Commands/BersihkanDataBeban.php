<?php

namespace App\Console\Commands;

use App\Services\Beban\PembuatDataBeban;
use Illuminate\Console\Command;

class BersihkanDataBeban extends Command
{
    protected $signature = 'beban:bersihkan';

    protected $description = 'Hapus semua data uji beban (kelas "UJI …", akun beban…, dst.)';

    public function handle(PembuatDataBeban $pembuat): int
    {
        $hasil = $pembuat->bersihkan();
        $this->info('Dihapus: '.collect($hasil)->map(fn ($n, $k) => "{$k}={$n}")->join(', '));

        return self::SUCCESS;
    }
}
