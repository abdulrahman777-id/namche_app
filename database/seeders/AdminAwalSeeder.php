<?php

namespace Database\Seeders;

use App\Enums\Peran;
use App\Enums\TipeAkun;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Akun Super Admin pertama untuk pemasangan awal (migrate:fresh --seed).
 *
 * Repositori ini publik, jadi yang disimpan di sini hanya HASH dari password acak 20 karakter; password aslinya
 * diserahkan terpisah kepada pemilik. Akun wajib mengganti password dan menyiapkan 2FA saat masuk pertama.
 * Aman dijalankan ulang: akun yang sudah ada (username atau email sama) tidak diubah, sehingga password yang
 * sudah diganti tidak ter-reset.
 */
class AdminAwalSeeder extends Seeder
{
    public const USERNAME = 'admin.sekolah';

    public const EMAIL = 'admin@sman6.sch.id';

    private const HASH_PASSWORD_AWAL = '$2y$10$ztfUMPgaXLIrtccZccS7LejSvPAPkc.1M1TwbARwE0YOwn5epvnWy';

    public function run(): void
    {
        $sudahAda = User::query()
            ->where('username', self::USERNAME)
            ->orWhereRaw('lower(email) = ?', [self::EMAIL])
            ->exists();

        if ($sudahAda) {
            return;
        }

        $user = User::query()->create([
            'name' => 'Super Admin',
            'username' => self::USERNAME,
            'email' => self::EMAIL,
            'password' => 'diganti-di-bawah',
            'tipe' => TipeAkun::Karyawan,
            'must_change_password' => true,
        ]);
        $user->assignRole(Peran::SuperAdmin->value);

        // Tulis hash langsung: cast 'hashed' akan menghash ulang bila biaya bcrypt berbeda dari konfigurasi.
        DB::table('users')->where('id', $user->id)->update(['password' => self::HASH_PASSWORD_AWAL]);
    }
}
