<?php

namespace App\Services\Jadwal;

use App\Models\JamPelajaran;

/** Jam pada tabel jam pelajaran tidak boleh saling tumpang tindih pada hari yang sama. */
class CekTumpangTindihJam
{
    /**
     * @param  string  $mulai  "HH:MM" atau "HH:MM:SS"
     * @return list<string>
     */
    public function cari(string $mulai, string $selesai, ?int $kecualiId = null, int $hariMulai = 1, int $hariSelesai = 7): array
    {
        $mulai = $this->normal($mulai);
        $selesai = $this->normal($selesai);

        if ($selesai <= $mulai) {
            return ['Jam selesai harus setelah jam mulai.'];
        }

        $tabrakan = JamPelajaran::query()
            ->where('jam_mulai', '<', $selesai)
            ->where('jam_selesai', '>', $mulai)
            ->where('hari_mulai', '<=', $hariSelesai)->where('hari_selesai', '>=', $hariMulai)
            ->when($kecualiId, fn ($q) => $q->where('id', '!=', $kecualiId))
            ->orderBy('urutan')
            ->get();

        return array_values($tabrakan->map(fn (JamPelajaran $j) => 'Tumpang tindih dengan jam ke-'.$j->urutan.' ('.$j->mulai().'–'.$j->selesai().', '.$j->hariTeks().').')->all());
    }

    private function normal(string $jam): string
    {
        return strlen($jam) === 5 ? $jam.':00' : $jam;
    }
}
