<?php

namespace App\Imports\Dapodik;

use App\Enums\Peran;

/**
 * Usulan role dari kolom Tugas Tambahan. Hanya saran: admin harus mengonfirmasi,
 * tidak ada role yang diberikan otomatis.
 */
final class SaranRole
{
    /** @return list<string> */
    public static function dari(?string $tugasTambahan): array
    {
        if ($tugasTambahan === null) {
            return [];
        }

        $teks = NamaKolom::normal($tugasTambahan);
        $saran = [];

        if (str_contains($teks, 'kepala sekolah') && ! str_contains($teks, 'wakil') && ! str_contains($teks, 'waka')) {
            $saran[] = Peran::KepalaSekolah->value;
        }

        if (str_contains($teks, 'wali kelas')) {
            $saran[] = Peran::WaliKelas->value;
        }

        if (str_contains($teks, 'waka') || str_contains($teks, 'wakil kepala')) {
            $bidang = collect(['kurikulum', 'kesiswaan', 'sarpras'])
                ->first(fn ($b) => str_contains($teks, $b));
            $saran[] = Peran::Waka->value.($bidang ? ':'.$bidang : '');
        }

        if (str_contains($teks, 'bk') || str_contains($teks, 'bimbingan')) {
            $saran[] = Peran::GuruBk->value;
        }

        return $saran;
    }
}
