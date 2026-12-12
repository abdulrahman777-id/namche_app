<?php

namespace App\Models;

use App\Enums\Izin;
use App\Enums\TipeAkun;
use Database\Factories\UserFactory;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property TipeAkun $tipe
 * @property ?string $app_authentication_secret
 * @property ?array<string> $app_authentication_recovery_codes
 */
#[Fillable(['name', 'username', 'email', 'password', 'tipe', 'must_change_password', 'terakhir_login'])]
#[Hidden(['password', 'remember_token', 'app_authentication_secret', 'app_authentication_recovery_codes'])]
class User extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'tipe' => TipeAkun::class,
            'must_change_password' => 'boolean',
            'terakhir_login' => 'datetime',
            'app_authentication_secret' => 'encrypted',
            'app_authentication_recovery_codes' => 'encrypted:array',
        ];
    }

    /** @return HasOne<Guru, $this> */
    public function guru(): HasOne
    {
        return $this->hasOne(Guru::class, 'user_id');
    }

    /** Akun siswa (username NISN). @return HasOne<Siswa, $this> */
    public function siswa(): HasOne
    {
        return $this->hasOne(Siswa::class, 'user_id');
    }

    /**
     * Siswa yang menjadi anak akun orang tua ini (satu NIS = satu akun).
     *
     * @return Collection<int, Siswa>
     */
    public function anak(): Collection
    {
        return Siswa::query()->whereHas('orangTua', fn ($q) => $q->where('user_id', $this->id))->orderBy('nama')->get();
    }

    public function getAppAuthenticationSecret(): ?string
    {
        return $this->app_authentication_secret;
    }

    public function saveAppAuthenticationSecret(#[\SensitiveParameter] ?string $secret): void
    {
        $this->forceFill(['app_authentication_secret' => $secret])->save();
    }

    public function getAppAuthenticationHolderName(): string
    {
        return (string) ($this->email ?: $this->username);
    }

    /** @return ?array<string> */
    public function getAppAuthenticationRecoveryCodes(): ?array
    {
        return $this->app_authentication_recovery_codes;
    }

    /** @param  ?array<string>  $codes */
    public function saveAppAuthenticationRecoveryCodes(#[\SensitiveParameter] ?array $codes): void
    {
        $this->forceFill(['app_authentication_recovery_codes' => $codes])->save();
    }

    /** Autentikasi dua langkah sudah disiapkan. */
    public function punya2fa(): bool
    {
        return filled($this->app_authentication_secret);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->can(match ($panel->getId()) {
            'pemantauan' => Izin::AksesPanelPemantauan->value,
            default => Izin::AksesPanelAdmin->value,
        });
    }
}
