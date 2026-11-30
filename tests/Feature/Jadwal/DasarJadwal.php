<?php

use App\Models\Guru;
use App\Models\JamPelajaran;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\TahunAjaran;

/**
 * Data dasar untuk tes jadwal: tahun ajaran aktif, dua kelas, tiga guru, dua mapel,
 * jam ke-1 sampai ke-3 (pelajaran) dan jam ke-4 (istirahat).
 *
 * @return array<string, mixed>
 */
function siapkanJadwal(): array
{
    $ta = TahunAjaran::query()->create(['nama' => '2026/2027', 'tanggal_mulai' => '2026-07-13', 'tanggal_selesai' => '2027-06-26', 'aktif' => true]);

    $jam = [];
    foreach ([[1, '07:00', '07:45', 'pelajaran'], [2, '07:45', '08:30', 'pelajaran'], [3, '08:30', '09:15', 'pelajaran'], [4, '09:15', '09:30', 'istirahat']] as [$u, $m, $s, $j]) {
        $jam[$u] = JamPelajaran::query()->create(['urutan' => $u, 'jam_mulai' => $m, 'jam_selesai' => $s, 'jenis' => $j]);
    }

    return [
        'ta' => $ta,
        'jam' => $jam,
        'k1' => Kelas::query()->create(['tahun_ajaran_id' => $ta->id, 'tingkat' => 10, 'nama' => 'X E-1']),
        'k2' => Kelas::query()->create(['tahun_ajaran_id' => $ta->id, 'tingkat' => 10, 'nama' => 'X E-2']),
        'budi' => Guru::query()->create(['nama' => 'Budi Santoso', 'nik' => '1', 'nip' => '198001012005011001']),
        'siti' => Guru::query()->create(['nama' => 'Siti Aminah', 'nik' => '2']),
        'dewi' => Guru::query()->create(['nama' => 'Dewi Lestari', 'nik' => '3', 'kode_asc' => 'DWL']),
        'mtk' => MataPelajaran::query()->create(['nama' => 'Matematika', 'kode' => 'MTK']),
        'bio' => MataPelajaran::query()->create(['nama' => 'Biologi']),
    ];
}
