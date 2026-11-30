<?php

namespace App\Actions\Akun;

use App\Actions\Audit\CatatAudit;
use App\Models\PasswordAwal;
use App\Models\User;

class ResetPasswordAction
{
    public function __construct(private CatatAudit $audit, private BuatAkunAction $buatAkun) {}

    /** Reset ke password acak baru. Password dapat dicetak satu kali lewat halaman cetak. */
    public function jalankan(User $user, ?string $kelompok = null): string
    {
        $baru = $this->buatAkun->passwordAcak();

        $user->forceFill(['password' => $baru, 'must_change_password' => true])->save();
        PasswordAwal::query()->updateOrCreate(['user_id' => $user->id], ['password' => $baru, 'kelompok' => $kelompok ?? 'Reset']);
        $this->audit->jalankan('password.reset', $user);

        return $baru;
    }
}
