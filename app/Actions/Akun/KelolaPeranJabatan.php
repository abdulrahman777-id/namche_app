<?php

namespace App\Actions\Akun;

use App\Actions\Audit\CatatAudit;
use App\Enums\Peran;
use App\Enums\TipeAkun;
use App\Models\PasswordAwal;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Peran jabatan yang TIDAK berasal dari penugasan (wali kelas, BK, waka diatur lewat menu penugasan):
 * Super Admin, Admin/TU, dan Kepala Sekolah. Hanya Super Admin yang dapat memberikan atau mencabutnya.
 */
class KelolaPeranJabatan
{
    /** @var list<Peran> */
    public const PERAN = [Peran::SuperAdmin, Peran::AdminTu, Peran::KepalaSekolah];

    public function __construct(private CatatAudit $audit, private BuatAkunAction $buatAkun) {}

    /** @return array<string, string> nilai => label */
    public static function opsi(): array
    {
        $hasil = [];
        foreach (self::PERAN as $p) {
            $hasil[$p->value] = $p->label();
        }

        return $hasil;
    }

    /**
     * @param  list<string>  $peranBaru  nilai peran jabatan yang diinginkan (peran lain tidak disentuh)
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function atur(User $pelaku, User $target, array $peranBaru): void
    {
        $this->pastikanSuperAdmin($pelaku);
        $jabatan = array_map(fn (Peran $p) => $p->value, self::PERAN);
        $peranBaru = array_values(array_intersect($jabatan, $peranBaru));

        if (in_array($target->tipe, [TipeAkun::Siswa, TipeAkun::OrangTua], true) && $peranBaru !== []) {
            throw ValidationException::withMessages(['peran' => 'Akun siswa/orang tua tidak dapat diberi peran jabatan.']);
        }
        if (array_intersect($peranBaru, [Peran::SuperAdmin->value, Peran::AdminTu->value]) !== [] && blank($target->email)) {
            throw ValidationException::withMessages(['peran' => 'Akun panel admin wajib memiliki email (dipakai untuk masuk /admin).']);
        }

        $lama = array_values(array_intersect($jabatan, $target->getRoleNames()->all()));
        $superAdmin = Peran::SuperAdmin->value;
        if (in_array($superAdmin, $lama, true) && ! in_array($superAdmin, $peranBaru, true)) {
            if ($target->is($pelaku)) {
                throw ValidationException::withMessages(['peran' => 'Anda tidak dapat mencabut peran Super Admin dari akun sendiri.']);
            }
            if (User::role($superAdmin)->count() <= 1) {
                throw ValidationException::withMessages(['peran' => 'Harus tersisa minimal satu Super Admin.']);
            }
        }

        if ($lama == $peranBaru) {
            return;
        }

        DB::transaction(function () use ($target, $jabatan, $peranBaru, $lama, $pelaku) {
            $lain = array_values(array_diff($target->getRoleNames()->all(), $jabatan));
            $target->syncRoles([...$lain, ...$peranBaru]);
            $this->audit->jalankan('akun.peran', $target, ['peran' => $lama], ['peran' => $peranBaru], userId: $pelaku->id);
        });
    }

    /**
     * Akun staf baru (mis. tata usaha) yang bukan guru. Password awal acak dicetak lewat menu Password Awal.
     *
     * @param  list<string>  $peran
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function buatStaf(User $pelaku, string $nama, string $username, string $email, array $peran): User
    {
        $this->pastikanSuperAdmin($pelaku);
        $nama = trim($nama);
        $username = trim($username);
        $email = Str::lower(trim($email));

        $galat = [];
        if ($nama === '') {
            $galat['nama'] = 'Nama wajib diisi.';
        }
        if (preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username) !== 1) {
            $galat['username'] = 'Username 3–50 karakter: huruf, angka, titik, strip, garis bawah.';
        } elseif (User::query()->where('username', $username)->exists()) {
            $galat['username'] = 'Username sudah dipakai.';
        }
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $galat['email'] = 'Email tidak valid.';
        } elseif (User::query()->whereRaw('lower(email) = ?', [$email])->exists()) {
            $galat['email'] = 'Email sudah dipakai.';
        }
        if ($galat !== []) {
            throw ValidationException::withMessages($galat);
        }

        return DB::transaction(function () use ($pelaku, $nama, $username, $email, $peran) {
            $hasil = $this->buatAkun->jalankan($nama, $username, TipeAkun::Karyawan, [], $email);
            PasswordAwal::query()->create(['user_id' => $hasil['user']->id, 'password' => $hasil['passwordAwal'], 'kelompok' => 'Staf']);
            $this->atur($pelaku, $hasil['user'], $peran);

            return $hasil['user'];
        });
    }

    /** Kosongkan autentikasi dua langkah (perangkat hilang). Pengguna menyiapkan ulang saat masuk berikutnya. */
    public function reset2fa(?User $pelaku, User $target): void
    {
        if ($pelaku !== null) {
            $this->pastikanSuperAdmin($pelaku);
        }

        $target->forceFill(['app_authentication_secret' => null, 'app_authentication_recovery_codes' => null])->save();
        $this->audit->jalankan('akun.reset_2fa', $target, null, null, null, $pelaku?->id);
    }

    /** @throws AuthorizationException */
    private function pastikanSuperAdmin(User $pelaku): void
    {
        if (! $pelaku->hasRole(Peran::SuperAdmin->value)) {
            throw new AuthorizationException('Hanya Super Admin yang dapat mengatur peran jabatan.');
        }
    }
}
