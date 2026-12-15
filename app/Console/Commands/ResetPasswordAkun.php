<?php

namespace App\Console\Commands;

use App\Actions\Akun\ResetPasswordAction;
use App\Models\User;
use Illuminate\Console\Command;

/** Jalan pulih bila semua admin lupa password: reset ke password acak (tampil sekali, wajib diganti saat masuk). */
class ResetPasswordAkun extends Command
{
    protected $signature = 'akun:reset-password {username : Username atau email akun yang direset}';

    protected $description = 'Reset password satu akun ke password acak (tampil sekali, dicatat di audit log)';

    public function handle(ResetPasswordAction $reset): int
    {
        $kunci = trim((string) $this->argument('username'));
        $user = User::query()->where('username', $kunci)->orWhereRaw('lower(email) = ?', [mb_strtolower($kunci)])->first();
        if ($user === null) {
            $this->error('Akun tidak ditemukan. Daftar akun Super Admin: php artisan tinker --execute="echo App\Models\User::role(\'super_admin\')->pluck(\'username\')->join(\', \');"');

            return self::FAILURE;
        }

        $baru = $reset->jalankan($user, 'Reset lewat server');

        $this->info("Password {$user->username} direset.");
        $this->line('Password baru (hanya tampil sekarang; wajib diganti saat masuk): '.$baru);

        return self::SUCCESS;
    }
}
