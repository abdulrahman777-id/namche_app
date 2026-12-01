<?php

namespace App\Console\Commands;

use App\Actions\Akun\BuatAkunAction;
use App\Enums\Peran;
use App\Enums\TipeAkun;
use App\Models\User;
use Illuminate\Console\Command;

/** Membuat akun Super Admin pertama saat pemasangan; password awal acak ditampilkan SATU kali dan wajib diganti saat masuk. */
class BuatSuperAdmin extends Command
{
    protected $signature = 'akun:buat-superadmin {nama : Nama lengkap} {username : Username (tanpa spasi)} {email : Email (dipakai untuk masuk panel admin)}';

    protected $description = 'Buat akun Super Admin (password awal acak, tampil sekali)';

    public function handle(BuatAkunAction $buat): int
    {
        $username = trim((string) $this->argument('username'));
        $email = strtolower(trim((string) $this->argument('email')));

        if (preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username) !== 1) {
            $this->error('Username hanya boleh huruf, angka, titik, strip, garis bawah (3–50 karakter).');

            return self::FAILURE;
        }
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->error('Email tidak valid.');

            return self::FAILURE;
        }
        if (User::query()->where('username', $username)->orWhereRaw('lower(email) = ?', [$email])->exists()) {
            $this->error('Username atau email sudah dipakai.');

            return self::FAILURE;
        }

        $hasil = $buat->jalankan((string) $this->argument('nama'), $username, TipeAkun::Guru, [Peran::SuperAdmin], $email);

        $this->info("Akun Super Admin dibuat: {$username} ({$email})");
        $this->line('Password awal (hanya tampil sekarang; wajib diganti saat masuk pertama): '.$hasil['passwordAwal']);

        return self::SUCCESS;
    }
}
