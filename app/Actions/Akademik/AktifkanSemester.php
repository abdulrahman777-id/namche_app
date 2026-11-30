<?php

namespace App\Actions\Akademik;

use App\Actions\Audit\CatatAudit;
use App\Models\Semester;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class AktifkanSemester
{
    public function __construct(private CatatAudit $audit) {}

    /** Semester hanya boleh aktif bila tahun ajarannya sedang aktif. */
    public function jalankan(Semester $semester): Semester
    {
        if (! $semester->tahunAjaran->aktif) {
            throw new InvalidArgumentException('Aktifkan tahun ajaran terlebih dahulu.');
        }

        return DB::transaction(function () use ($semester) {
            Semester::query()->where('aktif', true)->update(['aktif' => false]);
            $semester->update(['aktif' => true]);

            $this->audit->jalankan('semester.aktifkan', $semester, null, ['nama' => $semester->nama]);

            return $semester->refresh();
        });
    }
}
