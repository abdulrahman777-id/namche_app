<?php

namespace App\Services\Izin;

use App\Enums\Izin;
use App\Enums\JenisIzin;
use App\Enums\PeranPenyetuju;
use App\Enums\StatusIzin;
use App\Models\PengajuanIzin;
use App\Models\PengajuanIzinJam;
use App\Models\User;
use App\Services\Jadwal\GuruPiketService;
use App\Services\PenugasanService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Antrean pengajuan yang menunggu keputusan seorang pengguna (wali kelas, Waka Kesiswaan, guru, guru piket). */
class AntreanPersetujuan
{
    public function __construct(private PenugasanService $penugasan, private GuruPiketService $piket) {}

    /**
     * Izin harian: sakit/izin untuk wali kelas; dispensasi untuk Waka Kesiswaan.
     *
     * @return Collection<int, PengajuanIzin>
     */
    public function harian(User $user): Collection
    {
        $kelasWali = $user->can(Izin::SetujuiIzinHarian->value) ? $this->penugasan->kelasWaliIds($user)->all() : [];
        $wakaKes = $user->can(Izin::SetujuiDispensasi->value) && $this->penugasan->adalahWakaBidang($user, 'Kesiswaan');

        if ($kelasWali === [] && ! $wakaKes) {
            return collect();
        }

        return PengajuanIzin::query()
            ->with('siswa')
            ->where('status', StatusIzin::Diajukan->value)
            ->where(function (Builder $q) use ($kelasWali, $wakaKes) {
                if ($kelasWali !== []) {
                    $q->orWhere(fn (Builder $w) => $w->whereIn('jenis', [JenisIzin::Sakit->value, JenisIzin::Izin->value])
                        ->whereHas('siswa.rombel', fn (Builder $r) => $r->whereNull('tanggal_selesai')->whereIn('kelas_id', $kelasWali)));
                }
                if ($wakaKes) {
                    $q->orWhere('jenis', JenisIzin::Dispensasi->value);
                }
            })
            ->orderBy('tanggal_mulai')->orderBy('id')
            ->get();
    }

    /** @return Collection<int, PengajuanIzinJam> jam yang menunggu persetujuan guru pengajar ini */
    public function jam(User $user): Collection
    {
        $guruId = $user->can(Izin::SetujuiIzinPerJam->value) ? $this->penugasan->guruId($user) : null;
        if ($guruId === null) {
            return collect();
        }

        return PengajuanIzinJam::query()
            ->with(['pengajuan.siswa', 'jadwal.mataPelajaran', 'jadwal.kelas', 'jamPelajaran'])
            ->where('guru_pengajar_id', $guruId)
            ->where('status', PengajuanIzinJam::MENUNGGU)
            ->whereHas('pengajuan', fn (Builder $q) => $q->where('status', StatusIzin::Diajukan->value))
            ->whereDoesntHave('persetujuan', fn (Builder $q) => $q->where('peran_penyetuju', PeranPenyetuju::GuruPengajar->value))
            ->get()
            ->sortBy(fn (PengajuanIzinJam $j) => $j->pengajuan->tanggal_mulai->toDateString().'-'.str_pad((string) $j->jamPelajaran->urutan, 3, '0', STR_PAD_LEFT))
            ->values();
    }

    /**
     * Izin per jam pada tanggal ketika guru ini bertugas piket (jadwal tetap atau pengganti).
     *
     * @return Collection<int, PengajuanIzin>
     */
    public function piket(User $user): Collection
    {
        $guru = $user->can(Izin::SetujuiIzinPerJam->value) ? $user->guru : null;
        if ($guru === null) {
            return collect();
        }

        $kandidat = PengajuanIzin::query()
            ->with(['siswa', 'jam.jamPelajaran', 'jam.jadwal.mataPelajaran'])
            ->where('status', StatusIzin::Diajukan->value)->where('jenis', JenisIzin::PerJam->value)
            ->whereDoesntHave('persetujuan', fn (Builder $q) => $q->where('peran_penyetuju', PeranPenyetuju::GuruPiket->value))
            ->orderBy('tanggal_mulai')->orderBy('id')
            ->get();

        $piketPerTanggal = [];

        return $kandidat->filter(function (PengajuanIzin $izin) use ($guru, &$piketPerTanggal) {
            $tanggal = $izin->tanggal_mulai->toDateString();

            return $piketPerTanggal[$tanggal] ??= $this->piket->apakahPiket($guru, $tanggal);
        })->values();
    }

    public function jumlah(User $user): int
    {
        return $this->harian($user)->count() + $this->jam($user)->count() + $this->piket($user)->count();
    }
}
