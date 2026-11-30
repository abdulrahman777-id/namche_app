<?php

namespace App\Actions\Akun;

use App\Actions\Audit\CatatAudit;
use App\Enums\Peran;
use App\Enums\TipeAkun;
use App\Models\User;

class BuatAkunAction
{
    public function __construct(private CatatAudit $audit) {}

    /**
     * Buat akun dengan password awal acak. Password awal dikembalikan satu kali
     * (untuk dicetak admin) dan tidak disimpan dalam bentuk asli.
     *
     * @param  list<Peran>  $peran
     * @return array{user: User, passwordAwal: string}
     */
    public function jalankan(
        string $nama,
        string $username,
        TipeAkun $tipe,
        array $peran = [],
        ?string $email = null,
    ): array {
        $passwordAwal = $this->passwordAcak();

        $user = User::query()->create([
            'name' => $nama,
            'username' => $username,
            'email' => $email,
            'password' => $passwordAwal,
            'tipe' => $tipe,
            'must_change_password' => true,
        ]);

        if ($peran !== []) {
            $user->assignRole(array_map(fn (Peran $p) => $p->value, $peran));
        }

        $this->audit->jalankan('akun.buat', $user, null, ['username' => $username, 'tipe' => $tipe->value]);

        return ['user' => $user, 'passwordAwal' => $passwordAwal];
    }

    /** Hindari karakter yang mudah tertukar (0/O, 1/l/I) agar mudah dibaca di cetakan. */
    public function passwordAcak(int $panjang = 10): string
    {
        $abjad = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $hasil = '';
        for ($i = 0; $i < $panjang; $i++) {
            $hasil .= $abjad[random_int(0, strlen($abjad) - 1)];
        }

        return $hasil;
    }
}
