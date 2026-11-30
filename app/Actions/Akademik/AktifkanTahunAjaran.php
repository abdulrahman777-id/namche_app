<?php

namespace App\Actions\Akademik;

use App\Actions\Audit\CatatAudit;
use App\Models\Semester;
use App\Models\TahunAjaran;
use Illuminate\Support\Facades\DB;

class AktifkanTahunAjaran
{
    public function __construct(private CatatAudit $audit) {}

    /** Hanya satu tahun ajaran (dan semesternya) yang aktif pada satu waktu. */
    public function jalankan(TahunAjaran $tahunAjaran): TahunAjaran
    {
        return DB::transaction(function () use ($tahunAjaran) {
            $sebelumnya = TahunAjaran::aktif();

            Semester::query()->where('aktif', true)->update(['aktif' => false]);
            TahunAjaran::query()->where('aktif', true)->update(['aktif' => false]);

            $tahunAjaran->update(['aktif' => true]);

            $this->audit->jalankan(
                'tahun_ajaran.aktifkan',
                $tahunAjaran,
                ['aktif_sebelumnya' => $sebelumnya?->nama],
                ['aktif_sekarang' => $tahunAjaran->nama],
            );

            return $tahunAjaran->refresh();
        });
    }
}
