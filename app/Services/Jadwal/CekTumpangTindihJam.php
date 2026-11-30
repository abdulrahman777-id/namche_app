<?php

namespace App\Services\Jadwal;

use App\Models\JamPelajaran;

/** Jam pada tabel jam pelajaran global tidak boleh saling tumpang tindih. */
class CekTumpangTindihJam
{
    /**
     * @param  string  $mulai  "HH:MM" atau "HH:MM:SS"
     * @return list<string>
     */
    public function cari(string $mulai, string $selesai, ?int $kecualiId = null): array
    {
        $mulai = $this->normal($mulai);
        $selesai = $this->normal($selesai);

        if ($selesai <= $mulai) {
            return ['Jam selesai harus setelah jam mulai.'];
        }

        $tabrakan = JamPelajaran::query()
            ->where('jam_mulai', '<', $selesai)
            ->where('jam_selesai', '>', $mulai)
            ->when($kecualiId, fn ($q) => $q->where('id', '!=', $kecualiId))
            ->orderBy('urutan')
            ->get();

        return array_values($tabrakan->map(fn (JamPelajaran $j) => 'Tumpang tindih dengan jam ke-'.$j->urutan.' ('.$j->mulai().'–'.$j->selesai().').')->all());
    }

    private function normal(string $jam): string
    {
        return strlen($jam) === 5 ? $jam.':00' : $jam;
    }
}
