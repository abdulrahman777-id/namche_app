<?php

namespace App\Actions\Izin;

use App\Actions\Audit\CatatAudit;
use App\Enums\JenisIzin;
use App\Enums\PeranPenyetuju;
use App\Enums\StatusIzin;
use App\Models\PengajuanIzin;
use App\Models\PengajuanIzinJam;
use App\Models\PersetujuanIzin;
use App\Models\User;
use App\Services\Fonnte\PemberitahuanWa;
use App\Services\Izin\HitungStatusIzin;
use App\Services\Izin\IzinPresensiService;
use App\Services\Keamanan\PenyaringKonten;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Keputusan persetujuan izin (FR-13, FR-14). Menolak wajib disertai catatan.
 * Tiap penyetuju hanya dapat memutuskan satu kali untuk bagiannya.
 */
class PutuskanIzin
{
    public function __construct(
        private HitungStatusIzin $hitung,
        private IzinPresensiService $presensi,
        private CatatAudit $audit,
        private PemberitahuanWa $wa,
    ) {}

    /**
     * Izin harian oleh wali kelas (sakit/izin) atau Waka Kesiswaan (dispensasi).
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function harian(User $pengguna, PengajuanIzin $izin, bool $setuju, ?string $catatan = null): PengajuanIzin
    {
        Gate::forUser($pengguna)->authorize('putuskanHarian', $izin);
        $catatan = $this->periksa($setuju, $catatan);

        $peran = $izin->jenis === JenisIzin::Dispensasi ? PeranPenyetuju::WakaKesiswaan : PeranPenyetuju::WaliKelas;

        return $this->simpan($pengguna, $izin, null, $peran, $setuju, $catatan);
    }

    /** Guru pengajar memutuskan izin per jam untuk jamnya. */
    public function jam(User $pengguna, PengajuanIzinJam $jam, bool $setuju, ?string $catatan = null): PengajuanIzin
    {
        Gate::forUser($pengguna)->authorize('putuskanGuru', $jam);
        $catatan = $this->periksa($setuju, $catatan);

        return $this->simpan($pengguna, $jam->pengajuan, $jam, PeranPenyetuju::GuruPengajar, $setuju, $catatan);
    }

    /** Guru piket pada tanggal izin menyetujui sekali untuk semua jam pada pengajuan. */
    public function piket(User $pengguna, PengajuanIzin $izin, bool $setuju, ?string $catatan = null): PengajuanIzin
    {
        Gate::forUser($pengguna)->authorize('putuskanPiket', $izin);
        $catatan = $this->periksa($setuju, $catatan);

        return $this->simpan($pengguna, $izin, null, PeranPenyetuju::GuruPiket, $setuju, $catatan);
    }

    private function periksa(bool $setuju, ?string $catatan): ?string
    {
        $catatan = trim((string) $catatan);
        if (! $setuju && $catatan === '') {
            throw ValidationException::withMessages(['catatan' => 'Penolakan wajib disertai catatan.']);
        }

        PenyaringKonten::pastikan(['catatan' => $catatan]);

        return $catatan === '' ? null : $catatan;
    }

    private function simpan(User $pengguna, PengajuanIzin $izin, ?PengajuanIzinJam $jam, PeranPenyetuju $peran, bool $setuju, ?string $catatan): PengajuanIzin
    {
        $hasil = DB::transaction(function () use ($pengguna, $izin, $jam, $peran, $setuju, $catatan) {
            // Kunci baris agar dua penyetuju yang bersamaan tidak menghasilkan keputusan ganda.
            $izin = PengajuanIzin::query()->lockForUpdate()->findOrFail($izin->id);

            if ($izin->status !== StatusIzin::Diajukan) {
                throw ValidationException::withMessages(['status' => 'Pengajuan ini sudah '.$izin->status->value.'.']);
            }

            $sudah = PersetujuanIzin::query()
                ->where('pengajuan_izin_id', $izin->id)->where('peran_penyetuju', $peran->value)
                ->when($jam, fn ($q) => $q->where('pengajuan_izin_jam_id', $jam->id), fn ($q) => $q->whereNull('pengajuan_izin_jam_id'))
                ->exists();
            if ($sudah) {
                throw ValidationException::withMessages(['status' => 'Bagian ini sudah diputuskan.']);
            }

            PersetujuanIzin::query()->create([
                'pengajuan_izin_id' => $izin->id,
                'pengajuan_izin_jam_id' => $jam?->id,
                'peran_penyetuju' => $peran,
                'user_id' => $pengguna->id,
                'keputusan' => $setuju ? PersetujuanIzin::DISETUJUI : PersetujuanIzin::DITOLAK,
                'catatan' => $catatan,
                'waktu' => now(),
            ]);

            $izin->unsetRelation('persetujuan');
            $izin = $this->hitung->jalankan($izin);

            $this->audit->jalankan(
                $setuju ? 'izin.setujui' : 'izin.tolak',
                $izin,
                null,
                ['peran' => $peran->value, 'jam_id' => $jam?->id, 'status_pengajuan' => $izin->status->value],
                $catatan,
                $pengguna->id,
            );

            $this->presensi->terapkanKePresensiAda($izin);

            return $izin;
        });

        // Setelah commit: kegagalan notifikasi tidak boleh memengaruhi keputusan.
        $this->wa->izinDiputuskan($hasil);

        return $hasil;
    }
}
