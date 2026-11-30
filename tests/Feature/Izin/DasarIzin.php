<?php

use App\Enums\Peran;
use App\Models\BidangWaka;
use App\Models\Guru;
use App\Models\JadwalPelajaran;
use App\Models\JadwalPiket;
use App\Models\OrangTua;
use App\Models\PenugasanWaka;
use App\Models\SesiPembelajaran;

require_once __DIR__.'/../Presensi/DasarPresensi.php';

/**
 * Dunia uji perizinan, di atas dunia presensi: Senin jam 1 (Matematika, Budi), jam 2 (Biologi, Dewi),
 * jam 3 (Matematika, Siti) untuk X E-1; akun siswa dan orang tua Ani; guru piket Senin; Waka Kesiswaan.
 *
 * @return array<string, mixed>
 */
function siapkanIzin(): array
{
    $d = siapkanPresensi();

    $ani = $d['siswa']['Ani'];
    $d['userAni'] = akun(Peran::Siswa);
    $ani->update(['user_id' => $d['userAni']->id]);

    $d['userOrtuAni'] = akun(Peran::OrangTua);
    OrangTua::query()->create(['siswa_id' => $ani->id, 'user_id' => $d['userOrtuAni']->id, 'hubungan' => 'ibu', 'nama' => 'Ibu Ani']);

    // Orang tua dan siswa lain (untuk uji akses silang).
    $budiSiswa = $d['siswa']['Budi'];
    $d['userOrtuBudi'] = akun(Peran::OrangTua);
    OrangTua::query()->create(['siswa_id' => $budiSiswa->id, 'user_id' => $d['userOrtuBudi']->id, 'hubungan' => 'ibu', 'nama' => 'Ibu Budi']);
    $d['userBudiSiswa'] = akun(Peran::Siswa);
    $budiSiswa->update(['user_id' => $d['userBudiSiswa']->id]);

    $d['jadwal2'] = JadwalPelajaran::query()->create([
        'kelas_id' => $d['k1']->id, 'mata_pelajaran_id' => $d['bio']->id, 'guru_id' => $d['dewi']->id,
        'hari' => 1, 'jam_pelajaran_id' => $d['jam'][2]->id,
    ]);
    $d['jadwal3'] = JadwalPelajaran::query()->create([
        'kelas_id' => $d['k1']->id, 'mata_pelajaran_id' => $d['mtk']->id, 'guru_id' => $d['siti']->id,
        'hari' => 1, 'jam_pelajaran_id' => $d['jam'][3]->id,
    ]);
    $d['sesi2'] = SesiPembelajaran::query()->create([
        'jadwal_pelajaran_id' => $d['jadwal2']->id, 'kelas_id' => $d['k1']->id, 'tanggal' => SENIN_UJI,
        'guru_id_aktual' => $d['dewi']->id, 'status' => 'belum',
    ]);

    $d['piket'] = Guru::query()->create(['nama' => 'Pak Piket', 'nik' => '800']);
    $d['userPiket'] = akun(Peran::Guru, $d['piket']);
    JadwalPiket::query()->create(['guru_id' => $d['piket']->id, 'hari' => 1]);

    $d['wakaKes'] = Guru::query()->create(['nama' => 'Waka Kesiswaan', 'nik' => '801']);
    $d['userWakaKes'] = akun(Peran::Waka, $d['wakaKes']);
    PenugasanWaka::query()->create(['guru_id' => $d['wakaKes']->id, 'bidang_id' => BidangWaka::query()->where('nama', 'Kesiswaan')->value('id'), 'tahun_ajaran_id' => $d['ta']->id]);

    return $d;
}
