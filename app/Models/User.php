<?php

namespace App\Models;

use App\Enums\Izin;
use App\Enums\TipeAkun;
use Database\Factories\UserFactory;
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

#[Fillable(['name', 'username', 'email', 'password', 'tipe', 'must_change_password', 'terakhir_login'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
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

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->can(Izin::AksesPanelAdmin->value);
    }
}
