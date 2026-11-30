<?php

namespace App\Actions\Jadwal;

use App\Actions\Audit\CatatAudit;
use App\Exceptions\BentrokJadwal;
use App\Models\JadwalPelajaran;
use App\Services\Jadwal\CekBentrokJadwal;

class SimpanJadwalPelajaran
{
    public function __construct(private CekBentrokJadwal $cek, private CatatAudit $audit) {}

    /**
     * Buat atau ubah satu entri jadwal; menolak bila bentrok.
     *
     * @param  array{kelas_id: int, mata_pelajaran_id: int, guru_id: int, hari: int, jam_pelajaran_id: int}  $data
     *
     * @throws BentrokJadwal
     */
    public function jalankan(array $data, ?JadwalPelajaran $jadwal = null): JadwalPelajaran
    {
        $masalah = $this->cek->cari(
            (int) $data['kelas_id'], (int) $data['hari'], (int) $data['jam_pelajaran_id'], (int) $data['guru_id'], $jadwal?->id,
        );

        if ($masalah !== []) {
            throw new BentrokJadwal(implode(' ', $masalah));
        }

        $lama = $jadwal?->only(['kelas_id', 'mata_pelajaran_id', 'guru_id', 'hari', 'jam_pelajaran_id']);
        $jadwal ??= new JadwalPelajaran;
        $jadwal->fill($data)->save();

        $this->audit->jalankan($lama ? 'jadwal.ubah' : 'jadwal.buat', $jadwal, $lama, $data);

        return $jadwal;
    }
}
