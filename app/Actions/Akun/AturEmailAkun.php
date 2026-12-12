<?php

namespace App\Actions\Akun;

use App\Actions\Audit\CatatAudit;
use App\Enums\Izin;
use App\Enums\Peran;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Mengatur email akun (dipakai masuk ke panel admin atau pemantauan). Akun Super Admin hanya dapat diubah
 * oleh Super Admin, agar Admin/TU tidak dapat mengambil alih akun lewat email.
 */
class AturEmailAkun
{
    public function __construct(private CatatAudit $audit) {}

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function jalankan(User $pelaku, User $target, string $email): void
    {
        if (! $pelaku->can(Izin::KelolaAkun->value)) {
            throw new AuthorizationException('Anda tidak berhak mengatur akun.');
        }
        if ($target->hasRole(Peran::SuperAdmin->value) && ! $pelaku->hasRole(Peran::SuperAdmin->value)) {
            throw new AuthorizationException('Hanya Super Admin yang dapat mengubah akun Super Admin.');
        }

        $email = Str::lower(trim($email));
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw ValidationException::withMessages(['email' => 'Email tidak valid.']);
        }
        if (User::query()->whereRaw('lower(email) = ?', [$email])->where('id', '!=', $target->id)->exists()) {
            throw ValidationException::withMessages(['email' => 'Email sudah dipakai akun lain.']);
        }

        $lama = $target->email;
        if ($lama === $email) {
            return;
        }

        $target->forceFill(['email' => $email])->save();
        $this->audit->jalankan('akun.email', $target, ['email' => $lama], ['email' => $email], userId: $pelaku->id);
    }
}
