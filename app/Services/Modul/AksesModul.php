<?php

namespace App\Services\Modul;

use App\Actions\Audit\CatatAudit;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

/**
 * Siapa boleh memakai modul apa. Aturannya: modul harus ada di kode, saklarnya menyala, dan pengguna termasuk
 * di dalamnya (role otomatis modul, atau ditugaskan per pengguna). Izin di dalam modul tetap diatur role dan Policy.
 */
class AksesModul
{
    /** @var array<string, DefinisiModul> */
    private array $definisi = [];

    /** @var array<string, bool>|null kunci => aktif; hanya modul yang pernah disakelar */
    private ?array $saklar = null;

    /** @var array<int, list<string>> user_id => modul yang ditugaskan */
    private array $ditugaskan = [];

    /** @param  list<DefinisiModul>|null  $daftar  null = daftar bawaan di RegistriModul */
    public function __construct(?array $daftar = null)
    {
        foreach ($daftar ?? RegistriModul::bawaan() as $d) {
            $this->definisi[$d->kunci] = $d;
        }
    }

    /** @return array<string, DefinisiModul> */
    public function daftar(): array
    {
        return $this->definisi;
    }

    public function definisi(string $kunci): ?DefinisiModul
    {
        return $this->definisi[$kunci] ?? null;
    }

    public function aktif(string $kunci): bool
    {
        if (! isset($this->definisi[$kunci])) {
            return false;
        }

        $this->saklar ??= DB::table('modul')->pluck('aktif', 'kunci')->map(fn ($v) => (bool) $v)->all();

        return $this->saklar[$kunci] ?? true;
    }

    public function punya(User $user, string $kunci): bool
    {
        $d = $this->definisi[$kunci] ?? null;
        if ($d === null || ! $this->aktif($kunci)) {
            return false;
        }

        if (in_array('*', $d->peranOtomatis, true) || $user->hasAnyRole(['super_admin', ...$d->peranOtomatis])) {
            return true;
        }

        return in_array($kunci, $this->ditugaskan($user), true);
    }

    /** Untuk pengguna yang sedang masuk (resource, widget, dan halaman panel). */
    public function punyaSaya(string $kunci): bool
    {
        $user = auth()->user();

        return $user instanceof User && $this->punya($user, $kunci);
    }

    /** @return list<string> kunci modul yang ditugaskan langsung kepada pengguna */
    public function ditugaskan(User $user): array
    {
        return $this->ditugaskan[$user->id] ??= DB::table('modul_pengguna')->where('user_id', $user->id)->pluck('modul')->all();
    }

    /** @return array<string, DefinisiModul> */
    public function bisaDitugaskan(): array
    {
        return array_filter($this->definisi, fn (DefinisiModul $d) => $d->bisaDitugaskan);
    }

    public function jumlahDitugaskan(string $kunci): int
    {
        return DB::table('modul_pengguna')->where('modul', $kunci)->count();
    }

    public function setAktif(string $kunci, bool $aktif): void
    {
        abort_unless(isset($this->definisi[$kunci]), 404);
        $lama = $this->aktif($kunci);

        DB::table('modul')->updateOrInsert(['kunci' => $kunci], ['aktif' => $aktif, 'updated_at' => now(), 'created_at' => now()]);
        $this->saklar = null;

        if ($lama !== $aktif) {
            app(CatatAudit::class)->jalankan($aktif ? 'modul.nyala' : 'modul.mati', null, ['aktif' => $lama], ['aktif' => $aktif, 'modul' => $kunci]);
        }
    }

    /**
     * Atur modul yang ditugaskan kepada satu pengguna (hanya modul yang bisa ditugaskan).
     *
     * @param  list<string>  $kunci
     */
    public function atur(User $user, array $kunci): void
    {
        $dapat = array_keys($this->bisaDitugaskan());
        $baru = array_values(array_intersect($dapat, $kunci));
        $lama = array_values(array_intersect($dapat, $this->ditugaskan($user)));

        DB::transaction(function () use ($user, $baru, $lama, $dapat) {
            DB::table('modul_pengguna')->where('user_id', $user->id)->whereIn('modul', $dapat)->whereNotIn('modul', $baru)->delete();
            foreach (array_diff($baru, $lama) as $k) {
                DB::table('modul_pengguna')->insert(['user_id' => $user->id, 'modul' => $k, 'created_at' => now(), 'updated_at' => now()]);
            }

            foreach ($dapat as $k) {
                $peran = $this->definisi[$k]->peran;
                if ($peran === null || ! Role::query()->where('name', $peran)->exists()) {
                    continue;
                }
                in_array($k, $baru, true) ? $user->assignRole($peran) : $user->removeRole($peran);
            }
        });

        unset($this->ditugaskan[$user->id]);

        if ($lama !== $baru) {
            app(CatatAudit::class)->jalankan('modul.atur', $user, ['modul' => $lama], ['modul' => $baru]);
        }
    }
}
