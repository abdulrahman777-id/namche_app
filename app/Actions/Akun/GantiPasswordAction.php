<?php

namespace App\Actions\Akun;

use App\Actions\Audit\CatatAudit;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class GantiPasswordAction
{
    public const MIN_KARAKTER = 8;

    public function __construct(private CatatAudit $audit) {}

    /**
     * @throws ValidationException
     */
    public function jalankan(User $user, string $passwordLama, string $passwordBaru): void
    {
        if (! Hash::check($passwordLama, $user->password)) {
            throw ValidationException::withMessages([
                'passwordLama' => 'Password lama tidak sesuai.',
            ]);
        }

        if (mb_strlen($passwordBaru) < self::MIN_KARAKTER) {
            throw ValidationException::withMessages([
                'passwordBaru' => 'Password baru minimal '.self::MIN_KARAKTER.' karakter.',
            ]);
        }

        if (Hash::check($passwordBaru, $user->password)) {
            throw ValidationException::withMessages([
                'passwordBaru' => 'Password baru harus berbeda dari password lama.',
            ]);
        }

        $user->forceFill([
            'password' => $passwordBaru, // di-hash oleh cast 'hashed'
            'must_change_password' => false,
        ])->save();

        $this->audit->jalankan('password.ganti', $user, userId: $user->id);
    }
}
