<?php

namespace App\Services\Jadwal;

use App\Enums\Hari;
use App\Models\JadwalPelajaran;
use App\Models\JamPelajaran;

/**
 * Aturan bentrok jadwal pelajaran (FR-08):
 * - satu guru tidak boleh mengajar dua kelas pada hari dan jam yang sama;
 * - satu kelas tidak boleh memiliki dua pelajaran pada hari dan jam yang sama;
 * - jadwal hanya boleh memakai jam berjenis "pelajaran" (bukan istirahat).
 */
class CekBentrokJadwal
{
    /**
     * @return list<string> pesan masalah; kosong bila tidak bentrok
     */
    public function cari(int $kelasId, int $hari, int $jamId, int $guruId, ?int $kecualiId = null): array
    {
        $pesan = [];
        $namaHari = Hari::tryFrom($hari)?->label() ?? 'hari '.$hari;

        $jam = JamPelajaran::query()->find($jamId);
        if (! $jam) {
            return ['Jam pelajaran tidak ditemukan.'];
        }
        if ($jam->jenis !== JamPelajaran::PELAJARAN) {
            $pesan[] = 'Jam ke-'.$jam->urutan.' adalah '.($jam->jenis === JamPelajaran::KEGIATAN ? 'kegiatan' : 'waktu istirahat').', bukan jam pelajaran.';
        }
        if (! $jam->berlakuPada($hari)) {
            $pesan[] = 'Jam ke-'.$jam->urutan.' ('.$jam->mulai().'–'.$jam->selesai().') hanya berlaku pada '.$jam->hariTeks().', bukan '.$namaHari.'.';
        }

        $bentrokGuru = JadwalPelajaran::query()
            ->with(['kelas', 'guru'])
            ->where('guru_id', $guruId)->where('hari', $hari)->where('jam_pelajaran_id', $jamId)
            ->when($kecualiId, fn ($q) => $q->where('id', '!=', $kecualiId))
            ->first();
        if ($bentrokGuru) {
            $pesan[] = "{$bentrokGuru->guru->nama} sudah mengajar di kelas {$bentrokGuru->kelas->nama} pada {$namaHari} jam ke-{$jam->urutan}.";
        }

        $bentrokKelas = JadwalPelajaran::query()
            ->with(['kelas', 'mataPelajaran'])
            ->where('kelas_id', $kelasId)->where('hari', $hari)->where('jam_pelajaran_id', $jamId)
            ->when($kecualiId, fn ($q) => $q->where('id', '!=', $kecualiId))
            ->first();
        if ($bentrokKelas) {
            $pesan[] = "Kelas {$bentrokKelas->kelas->nama} sudah punya pelajaran {$bentrokKelas->mataPelajaran->nama} pada {$namaHari} jam ke-{$jam->urutan}.";
        }

        return $pesan;
    }
}
