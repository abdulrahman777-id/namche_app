<?php

namespace App\Services\Pengumuman;

use App\Enums\Peran;
use App\Enums\SasaranPengumuman;
use App\Models\Kelas;
use App\Models\OrangTua;
use App\Models\Pengumuman;
use App\Models\Rombel;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/** Siapa yang menjadi sasaran dan siapa yang berhak melihat sebuah pengumuman (FR-22). */
class AudiensPengumuman
{
    /**
     * Siswa pada penempatan berjalan (rombel aktif) di tahun ajaran aktif yang menjadi sasaran.
     *
     * @return Builder<Siswa>
     */
    public function siswa(SasaranPengumuman $sasaran, ?int $tingkat = null, ?int $kelasId = null): Builder
    {
        $kelas = Kelas::query()->select('id')->where('tahun_ajaran_id', TahunAjaran::aktif()?->id)
            ->when($sasaran === SasaranPengumuman::Angkatan, fn ($q) => $q->where('tingkat', $tingkat))
            ->when($sasaran === SasaranPengumuman::Kelas, fn ($q) => $q->whereKey($kelasId));

        return Siswa::query()->whereIn('id', Rombel::query()->select('siswa_id')->whereNull('tanggal_selesai')->whereIn('kelas_id', $kelas));
    }

    /** Jumlah nomor WhatsApp orang tua terverifikasi (unik) yang akan menerima pesan. */
    public function perkiraanNomorWa(SasaranPengumuman $sasaran, ?int $tingkat = null, ?int $kelasId = null): int
    {
        return OrangTua::query()
            ->whereIn('siswa_id', $this->siswa($sasaran, $tingkat, $kelasId)->select('id'))
            ->whereNotNull('no_wa')->whereNotNull('no_wa_terverifikasi_pada')
            ->distinct()->count('no_wa');
    }

    /** Hanya siswa dan orang tua yang disaring menurut sasaran; staf melihat semuanya. */
    public function terbatas(User $user): bool
    {
        return $user->hasAnyRole([Peran::Siswa->value, Peran::OrangTua->value]) && ! $user->hasAnyRole([
            Peran::SuperAdmin->value, Peran::AdminTu->value, Peran::KepalaSekolah->value, Peran::Waka->value,
            Peran::WaliKelas->value, Peran::Guru->value, Peran::GuruPiket->value, Peran::GuruBk->value,
        ]);
    }

    /**
     * Pengumuman yang boleh dilihat pengguna, terbaru dulu.
     *
     * @return Builder<Pengumuman>
     */
    public function untuk(User $user): Builder
    {
        $kueri = Pengumuman::query()->latest('id');

        if (! $this->terbatas($user)) {
            return $kueri;
        }

        $kelasIds = $this->kelasIdsPengguna($user);
        $tingkat = Kelas::query()->whereIn('id', $kelasIds)->pluck('tingkat')->unique()->all();

        return $kueri->where(function (Builder $q) use ($kelasIds, $tingkat) {
            $q->where('sasaran', SasaranPengumuman::Semua->value)
                ->orWhere(fn ($x) => $x->where('sasaran', SasaranPengumuman::Angkatan->value)->whereIn('tingkat', $tingkat))
                ->orWhere(fn ($x) => $x->where('sasaran', SasaranPengumuman::Kelas->value)->whereIn('kelas_id', $kelasIds));
        });
    }

    /** @return list<int> kelas (penempatan berjalan) siswa itu sendiri atau anak-anaknya */
    public function kelasIdsPengguna(User $user): array
    {
        $siswaIds = $user->anak()->pluck('id')->all();
        $sendiri = Siswa::query()->where('user_id', $user->id)->value('id');
        if ($sendiri !== null) {
            $siswaIds[] = (int) $sendiri;
        }

        return Rombel::query()->whereIn('siswa_id', $siswaIds)->whereNull('tanggal_selesai')
            ->pluck('kelas_id')->map(fn ($i) => (int) $i)->unique()->values()->all();
    }
}
