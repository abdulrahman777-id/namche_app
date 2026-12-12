<?php

namespace App\Actions\Akun;

use App\Actions\Audit\CatatAudit;
use App\Enums\TipeAkun;
use App\Models\OrangTua;
use App\Models\PasswordAwal;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Password awal dicetak sekali lalu dihapus (password asli tidak tersimpan, hanya hash), jadi daftar yang sudah
 * dibuka tidak dapat ditampilkan lagi. Untuk akun yang BELUM PERNAH masuk, password awalnya dapat dibuat ulang
 * dan disiapkan untuk dicetak lagi. Akun yang sudah pernah masuk tidak disentuh (gunakan Reset password per akun).
 */
class BuatUlangPasswordAwal
{
    /** @var list<string> */
    private const PERAN_PANEL = ['super_admin', 'admin_tu', 'kepala_sekolah', 'waka'];

    public function __construct(private ResetPasswordAction $reset, private CatatAudit $audit) {}

    /**
     * Akun yang belum pernah masuk, belum punya daftar cetak yang menunggu, dan bukan akun panel (Super Admin, Admin/TU, Kepala Sekolah, Waka).
     *
     * @return Collection<int, array{user: User, kelompok: string}>
     */
    public function kandidat(?string $kelompok = null): Collection
    {
        $akun = $this->kueri()->orderBy('name')->get();

        return $this->beriKelompok($akun, $kelompok);
    }

    /** @return Builder<User> */
    private function kueri(): Builder
    {
        return User::query()
            ->where('must_change_password', true)
            ->whereNull('terakhir_login')
            ->whereIn('tipe', [TipeAkun::Guru->value, TipeAkun::Karyawan->value, TipeAkun::Siswa->value, TipeAkun::OrangTua->value])
            ->whereNotIn('id', PasswordAwal::query()->select('user_id'))
            // Akun panel desktop (Super Admin, Admin/TU, Kepala Sekolah, Waka) masuk lewat email + 2FA: jangan disentuh.
            ->whereNull('app_authentication_secret')
            ->whereDoesntHave('roles', fn ($q) => $q->whereIn('name', self::PERAN_PANEL));
    }

    /**
     * @param  Collection<int, User>  $akun
     * @return Collection<int, array{user: User, kelompok: string}>
     */
    private function beriKelompok(Collection $akun, ?string $kelompok): Collection
    {
        $kelasSiswa = Siswa::query()->whereIn('user_id', $akun->where('tipe', TipeAkun::Siswa)->pluck('id'))
            ->with('rombelAktif.kelas')->get()->mapWithKeys(fn (Siswa $s) => [$s->user_id => $s->rombelAktif?->kelas?->nama]);
        $kelasOrtu = OrangTua::query()->whereIn('user_id', $akun->where('tipe', TipeAkun::OrangTua)->pluck('id'))
            ->with('siswa.rombelAktif.kelas')->get()->groupBy('user_id')
            ->map(fn (Collection $o) => $o->map(fn (OrangTua $x) => $x->siswa?->rombelAktif?->kelas?->nama)->filter()->first());

        return $akun->map(fn (User $u) => [
            'user' => $u,
            'kelompok' => match ($u->tipe) {
                TipeAkun::Guru => 'Guru',
                TipeAkun::Karyawan => 'Staf',
                TipeAkun::Siswa => $kelasSiswa[$u->id] ?? 'Siswa',
                default => $kelasOrtu[$u->id] ?? 'Orang Tua',
            },
        ])->when($kelompok !== null, fn (Collection $c) => $c->where('kelompok', $kelompok))->values();
    }

    /** @return array<string, int> kelompok => jumlah akun (rinci per kelas; agak berat, hanya saat memilih kelompok) */
    public function ringkasan(): array
    {
        return $this->kandidat()->countBy('kelompok')->sortKeys()->all();
    }

    /** Ringkas per jenis akun dengan satu kueri ringan (untuk tampilan halaman yang disegarkan berkala). @return array<string, int> */
    public function ringkasanPerJenis(): array
    {
        $label = [TipeAkun::Guru->value => 'Guru', TipeAkun::Karyawan->value => 'Staf', TipeAkun::Siswa->value => 'Siswa', TipeAkun::OrangTua->value => 'Orang tua'];
        $hasil = [];
        foreach ($this->kueri()->toBase()->selectRaw('tipe, count(*) as jumlah')->groupBy('tipe')->get() as $baris) {
            $hasil[$label[$baris->tipe] ?? (string) $baris->tipe] = (int) $baris->jumlah;
        }

        return $hasil;
    }

    /** @return int jumlah akun yang password awalnya dibuat ulang */
    public function jalankan(?string $kelompok = null, ?int $pelakuId = null): int
    {
        $jumlah = 0;
        foreach ($this->kandidat($kelompok) as $k) {
            $this->reset->jalankan($k['user'], $k['kelompok']);
            $jumlah++;
        }

        $this->audit->jalankan('password_awal.buat_ulang', null, null, ['kelompok' => $kelompok ?? 'semua', 'jumlah' => $jumlah], userId: $pelakuId);

        return $jumlah;
    }
}
