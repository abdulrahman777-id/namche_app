<?php

namespace App\Console\Commands;

use App\Actions\Akun\KelolaPeranJabatan;
use App\Models\User;
use Illuminate\Console\Command;

/** Pemulihan darurat dari server bila semua Super Admin kehilangan aplikasi autentikator dan kode pemulihan. */
class ResetDuaLangkah extends Command
{
    protected $signature = 'akun:reset-2fa {username : Username akun yang direset}';

    protected $description = 'Kosongkan autentikasi dua langkah satu akun (dicatat di audit log)';

    public function handle(KelolaPeranJabatan $kelola): int
    {
        $user = User::query()->where('username', (string) $this->argument('username'))->first();
        if ($user === null) {
            $this->error('Akun tidak ditemukan.');

            return self::FAILURE;
        }

        $kelola->reset2fa(null, $user);
        $this->info("Autentikasi dua langkah {$user->username} dikosongkan. Pengguna menyiapkannya lagi saat masuk ke /admin.");

        return self::SUCCESS;
    }
}
