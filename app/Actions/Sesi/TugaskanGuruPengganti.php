<?php

namespace App\Actions\Sesi;

use App\Actions\Audit\CatatAudit;
use App\Exceptions\BentrokJadwal;
use App\Models\Guru;
use App\Models\PengajuanIzinJam;
use App\Models\SesiPembelajaran;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;

class TugaskanGuruPengganti
{
    public function __construct(private CatatAudit $audit) {}

    /**
     * Tetapkan guru yang sebenarnya mengajar pada sesi ini. Guru terjadwal tetap tercatat di jadwal.
     * Memilih guru terjadwal sendiri membatalkan penggantian.
     *
     * @throws AuthorizationException
     * @throws BentrokJadwal
     */
    public function jalankan(SesiPembelajaran $sesi, Guru $pengganti, User $oleh): SesiPembelajaran
    {
        Gate::forUser($oleh)->authorize('tugaskanPengganti', $sesi);

        if ($sesi->status === SesiPembelajaran::SELESAI) {
            throw new BentrokJadwal('Sesi yang sudah ditutup tidak dapat diganti gurunya.');
        }

        $bentrok = SesiPembelajaran::query()
            ->where('id', '!=', $sesi->id)
            ->whereDate('tanggal', $sesi->tanggal->toDateString())
            ->where('guru_id_aktual', $pengganti->id)
            ->whereHas('jadwal', fn ($q) => $q->where('jam_pelajaran_id', $sesi->jadwal->jam_pelajaran_id))
            ->with('kelas')
            ->first();
        if ($bentrok) {
            throw new BentrokJadwal("{$pengganti->nama} sudah mengajar di kelas {$bentrok->kelas->nama} pada jam yang sama.");
        }

        $lama = $sesi->guru_id_aktual;
        $sesi->update([
            'guru_id_aktual' => $pengganti->id,
            'diganti_oleh' => $pengganti->id === $sesi->jadwal->guru_id ? null : $oleh->id,
        ]);

        // Izin per jam yang masih menunggu untuk sesi ini kini diputuskan oleh guru yang mengajar.
        PengajuanIzinJam::query()
            ->where('status', PengajuanIzinJam::MENUNGGU)
            ->where(fn ($q) => $q->where('sesi_id', $sesi->id)->orWhere(fn ($w) => $w
                ->where('jadwal_pelajaran_id', $sesi->jadwal_pelajaran_id)
                ->whereHas('pengajuan', fn ($p) => $p->whereDate('tanggal_mulai', $sesi->tanggal->toDateString()))))
            ->update(['guru_pengajar_id' => $pengganti->id]);

        $this->audit->jalankan('sesi.guru_pengganti', $sesi, ['guru_id_aktual' => $lama], ['guru_id_aktual' => $pengganti->id], userId: $oleh->id);

        return $sesi->refresh();
    }
}
