<?php

namespace App\Actions\Akun;

use App\Actions\Audit\CatatAudit;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MasukAction
{
    public const MAKS_PERCOBAAN = 5;

    public const DETIK_KUNCI = 900; // 15 menit

    public function __construct(private CatatAudit $audit) {}

    /**
     * Masuk dengan username (NIS/NISN/NIP) atau email.
     *
     * @throws ValidationException
     */
    public function jalankan(string $identitas, string $password, bool $ingat, string $ip): User
    {
        $identitas = trim($identitas);
        $kunci = $this->kunci($identitas, $ip);

        if (RateLimiter::tooManyAttempts($kunci, self::MAKS_PERCOBAAN)) {
            $menit = (int) ceil(RateLimiter::availableIn($kunci) / 60);

            throw ValidationException::withMessages([
                'identitas' => "Terlalu banyak percobaan masuk. Coba lagi dalam {$menit} menit.",
            ]);
        }

        $user = $this->cariUser($identitas);

        if (! $user || ! Hash::check($password, $user->password)) {
            RateLimiter::hit($kunci, self::DETIK_KUNCI);

            throw ValidationException::withMessages([
                'identitas' => 'Username atau password tidak sesuai.',
            ]);
        }

        RateLimiter::clear($kunci);

        Auth::login($user, $ingat);
        $user->forceFill(['terakhir_login' => now()])->save();
        $this->audit->jalankan('login', $user, userId: $user->id);

        return $user;
    }

    private function cariUser(string $identitas): ?User
    {
        return User::query()
            ->where('username', $identitas)
            ->orWhereRaw('lower(email) = ?', [Str::lower($identitas)])
            ->first();
    }

    private function kunci(string $identitas, string $ip): string
    {
        return 'masuk|'.Str::lower($identitas).'|'.$ip;
    }
}
