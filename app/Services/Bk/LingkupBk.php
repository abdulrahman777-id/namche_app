<?php

namespace App\Services\Bk;

use App\Enums\Izin;
use App\Models\Kelas;
use App\Models\PenugasanBk;
use App\Models\Rombel;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\PenugasanService;
use Illuminate\Support\Collection;

/**
 * Cakupan modul BK: Guru BK pada kelas penugasannya (tahun ajaran aktif), Kepala Sekolah (hanya baca) pada semua kelas.
 */
class LingkupBk
{
    public function __construct(private PenugasanService $penugasan) {}

    /** Guru BK yang boleh menulis catatan. */
    public function penulis(User $user): bool
    {
        return $user->can(Izin::KelolaCatatanBk->value) && $this->penugasan->guruId($user) !== null;
    }

    /** Kepala Sekolah (dan siapa pun yang diberi hak lihat catatan BK): hanya baca. */
    public function pembaca(User $user): bool
    {
        return $user->can(Izin::LihatCatatanBk->value);
    }

    /** @return list<int>|null null = semua kelas; daftar kosong = tidak ada kelas */
    public function kelasIds(User $user): ?array
    {
        if ($this->pembaca($user)) {
            return null;
        }

        $guruId = $this->penugasan->guruId($user);
        $ta = TahunAjaran::aktif();
        if (! $this->penulis($user) || $guruId === null || ! $ta) {
            return [];
        }

        return PenugasanBk::query()->where('guru_id', $guruId)->where('tahun_ajaran_id', $ta->id)->pluck('kelas_id')->map(fn ($i) => (int) $i)->all();
    }

    public function berhak(User $user): bool
    {
        $ids = $this->kelasIds($user);

        return $ids === null || $ids !== [];
    }

    /** Kelas (tahun ajaran aktif) dalam cakupan, id => nama. @return \Illuminate\Support\Collection<int, string> */
    public function kelasOpsi(User $user): Collection
    {
        $ids = $this->kelasIds($user);

        return Kelas::query()->where('tahun_ajaran_id', TahunAjaran::aktif()?->id)
            ->when($ids !== null, fn ($q) => $q->whereIn('id', $ids ?? []))->orderBy('tingkat')->orderBy('nama')->pluck('nama', 'id');
    }

    /** Apakah siswa berada pada penempatan berjalan di salah satu kelas dalam cakupan. */
    public function mencakupSiswa(User $user, Siswa $siswa): bool
    {
        $ids = $this->kelasIds($user);
        if ($ids === []) {
            return false;
        }

        return Rombel::query()->where('siswa_id', $siswa->id)->whereNull('tanggal_selesai')
            ->whereIn('kelas_id', $this->kelasOpsi($user)->keys())->exists();
    }
}
