<?php

namespace App\Actions\Siswa;

use App\Actions\Audit\CatatAudit;
use App\Models\Kelas;
use App\Models\Rombel;
use App\Models\Siswa;
use Illuminate\Support\Facades\DB;

class PindahkanSiswa
{
    public function __construct(private CatatAudit $audit) {}

    /** Pindahkan siswa ke kelas lain; penempatan lama ditutup sehingga riwayat tersimpan. */
    public function jalankan(Siswa $siswa, Kelas $tujuan, ?string $alasan = null): Rombel
    {
        return DB::transaction(function () use ($siswa, $tujuan, $alasan) {
            $aktif = Rombel::query()->where('siswa_id', $siswa->id)->whereNull('tanggal_selesai')->latest('tanggal_mulai')->first();

            if ($aktif && $aktif->kelas_id === $tujuan->id) {
                return $aktif;
            }

            $aktif?->update(['tanggal_selesai' => now()->toDateString()]);
            $baru = Rombel::query()->create([
                'kelas_id' => $tujuan->id,
                'siswa_id' => $siswa->id,
                'tanggal_mulai' => now()->toDateString(),
            ]);

            $this->audit->jalankan('siswa.pindah_kelas', $siswa, ['kelas_id' => $aktif?->kelas_id], ['kelas_id' => $tujuan->id], $alasan);

            return $baru;
        });
    }
}
