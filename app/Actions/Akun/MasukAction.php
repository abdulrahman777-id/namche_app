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

    /** Batas kegagalan per IP (semua akun) dalam 15 menit; longgar karena wifi sekolah memakai satu IP bersama. */
    public const MAKS_GAGAL_PER_IP = 300;

    /** Penanda sesi yang dibuat lewat /masuk (tanpa tantangan 2FA panel admin). */
    public const PENANDA_SESI = 'masuk_lewat_pwa';

    private static ?string $hashPalsu = null;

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

        $kunciIp = 'masuk-ip|'.$ip;
        if (RateLimiter::tooManyAttempts($kunci, self::MAKS_PERCOBAAN) || RateLimiter::tooManyAttempts($kunciIp, self::MAKS_GAGAL_PER_IP)) {
            $menit = max(1, (int) ceil(max(RateLimiter::availableIn($kunci), RateLimiter::availableIn($kunciIp)) / 60));

            throw ValidationException::withMessages([
                'identitas' => "Terlalu banyak percobaan masuk. Coba lagi dalam {$menit} menit.",
            ]);
        }

        $user = $this->cariUser($identitas);

        // Akun tidak ada tetap memeriksa hash palsu agar waktu respons tidak membocorkan keberadaan username.
        if ($user === null) {
            Hash::check($password, self::hashPalsu());
            $cocok = false;
        } else {
            $cocok = Hash::check($password, $user->password);
        }

        if ($user === null || ! $cocok) {
            RateLimiter::hit($kunci, self::DETIK_KUNCI);
            RateLimiter::hit($kunciIp, self::DETIK_KUNCI);

            throw ValidationException::withMessages([
                'identitas' => 'Username atau password tidak sesuai.',
            ]);
        }

        RateLimiter::clear($kunci);

        Auth::login($user, $ingat);
        // Sesi dari /masuk tidak melewati tantangan 2FA; panel admin meminta masuk ulang (lihat WajibkanMfaAdmin).
        session()->put(self::PENANDA_SESI, true);
        $user->forceFill(['terakhir_login' => now()])->save();
        $this->audit->jalankan('login', $user, userId: $user->id);

        return $user;
    }

    private static function hashPalsu(): string
    {
        return self::$hashPalsu ??= Hash::make(Str::random(32));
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
