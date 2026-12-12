<?php

namespace App\Actions\Presensi;

use App\Actions\Audit\CatatAudit;
use App\Enums\StatusPresensi;
use App\Models\Presensi;
use App\Models\SesiPembelajaran;
use App\Models\Siswa;
use App\Models\User;
use App\Services\Fonnte\PemberitahuanWa;
use App\Services\Keamanan\PenyaringKonten;
use App\Services\Presensi\RosterSesi;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** Koreksi presensi oleh wali kelas (FR-12): nilai lama, nilai baru, pelaku, dan alasan masuk audit log. */
class KoreksiPresensi
{
    public function __construct(private RosterSesi $roster, private CatatAudit $audit, private PemberitahuanWa $wa) {}

    /**
     * @return Presensi|null null bila tidak ada yang berubah
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function jalankan(SesiPembelajaran $sesi, Siswa $siswa, StatusPresensi $baru, string $alasan, User $pelaku, ?string $keterangan = null): ?Presensi
    {
        Gate::forUser($pelaku)->authorize('koreksi', $sesi);

        $alasan = trim($alasan);
        if ($alasan === '') {
            throw ValidationException::withMessages(['alasan' => 'Alasan koreksi wajib diisi.']);
        }
        PenyaringKonten::pastikan(['alasan' => $alasan, 'keterangan' => $keterangan]);

        if (! $this->roster->siswa($sesi)->contains('id', $siswa->id)) {
            throw ValidationException::withMessages(['siswa' => 'Siswa bukan anggota kelas pada sesi ini.']);
        }

        $keterangan = trim((string) $keterangan) === '' ? null : trim((string) $keterangan);

        $hasil = DB::transaction(function () use ($sesi, $siswa, $baru, $alasan, $pelaku, $keterangan) {
            $presensi = Presensi::query()->where('sesi_id', $sesi->id)->where('siswa_id', $siswa->id)->first();
            $lama = $presensi?->status;

            if ($presensi && $lama === $baru && $presensi->keterangan === $keterangan) {
                return null;
            }

            $presensi ??= new Presensi(['sesi_id' => $sesi->id, 'siswa_id' => $siswa->id]);
            $nilaiLama = ['status' => $lama?->value, 'keterangan' => $presensi->keterangan];

            $presensi->fill([
                'status' => $baru,
                'keterangan' => $baru === StatusPresensi::Hadir ? null : $keterangan,
                'diubah_oleh' => $pelaku->id,
            ])->save();

            $this->audit->jalankan(
                'presensi.koreksi',
                $presensi,
                $nilaiLama + ['siswa' => $siswa->nama, 'sesi_id' => $sesi->id],
                ['status' => $baru->value, 'keterangan' => $presensi->keterangan],
                $alasan,
                $pelaku->id,
            );

            return $presensi;
        });

        if ($hasil !== null && $baru === StatusPresensi::Alpa) {
            $this->wa->alpa($sesi, [$siswa->id]);
        }

        return $hasil;
    }
}
