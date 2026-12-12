<?php

namespace App\Actions\Akun;

use App\Actions\Audit\CatatAudit;
use App\Enums\Peran;
use App\Models\PasswordAwal;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

class ResetPasswordAction
{
    public function __construct(private CatatAudit $audit, private BuatAkunAction $buatAkun) {}

    /** Peran akun panel: password-nya hanya boleh direset Super Admin (mencegah pengambilalihan akun oleh Admin/TU). */
    private const PERAN_PANEL = [Peran::SuperAdmin, Peran::AdminTu, Peran::KepalaSekolah, Peran::Waka];

    /** Super Admin boleh mereset siapa pun; yang lain hanya akun guru, staf non-panel, siswa, dan orang tua. */
    public function boleh(?User $pelaku, User $target): bool
    {
        if ($pelaku?->hasRole(Peran::SuperAdmin->value)) {
            return true;
        }

        return ! $target->hasAnyRole(array_map(fn (Peran $p) => $p->value, self::PERAN_PANEL));
    }

    /** Reset ke password acak baru. Password dapat dicetak satu kali lewat halaman cetak. */
    public function jalankan(User $user, ?string $kelompok = null): string
    {
        // Pelaku manusia (bukan job/CLI) wajib diizinkan; kontrol ini juga berlaku bila tombolnya dipanggil langsung.
        if (auth()->check() && ! $this->boleh(auth()->user(), $user)) {
            throw new AuthorizationException('Hanya Super Admin yang boleh mereset password akun ini.');
        }

        $baru = $this->buatAkun->passwordAcak();

        $user->forceFill(['password' => $baru, 'must_change_password' => true])->save();
        PasswordAwal::query()->updateOrCreate(['user_id' => $user->id], ['password' => $baru, 'kelompok' => $kelompok ?? 'Reset']);
        $this->audit->jalankan('password.reset', $user);

        return $baru;
    }
}
