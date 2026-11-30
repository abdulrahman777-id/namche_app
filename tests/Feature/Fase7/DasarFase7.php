<?php

use App\Models\JadwalPelajaran;
use App\Models\Presensi;
use App\Models\SesiPembelajaran;

require_once __DIR__.'/../Izin/DasarIzin.php';

/** Buat sesi pada tanggal lalu isi presensi: $status = [nama siswa => status]; lainnya hadir. */
function isiHari(array $d, string $tanggal, array $status = [], ?JadwalPelajaran $jadwal = null): SesiPembelajaran
{
    $jadwal ??= $d['jadwal'];
    // whereDate: SQLite menyimpan tanggal dengan jam, sehingga pencocokan langsung gagal.
    $sesi = SesiPembelajaran::query()->where('jadwal_pelajaran_id', $jadwal->id)->whereDate('tanggal', $tanggal)->first()
        ?? SesiPembelajaran::query()->create(['jadwal_pelajaran_id' => $jadwal->id, 'tanggal' => $tanggal, 'kelas_id' => $jadwal->kelas_id, 'guru_id_aktual' => $jadwal->guru_id, 'status' => 'selesai']);

    foreach ($d['siswa'] as $nama => $siswa) {
        Presensi::query()->updateOrCreate(['sesi_id' => $sesi->id, 'siswa_id' => $siswa->id], ['status' => $status[$nama] ?? 'hadir']);
    }

    return $sesi;
}
