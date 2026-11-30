<?php

use App\Enums\Peran;
use App\Models\Guru;
use App\Models\JadwalPelajaran;
use App\Models\Rombel;
use App\Models\SesiPembelajaran;
use App\Models\Siswa;
use App\Models\User;
use App\Models\WaliKelas;
use Illuminate\Support\Carbon;

require_once __DIR__.'/../Jadwal/DasarJadwal.php';

/** Senin 7 Desember 2026, jam 08:00 WIB; di dalam tahun ajaran 2026/2027. */
const SENIN_UJI = '2026-12-07';

function waktuUji(string $tanggal = SENIN_UJI, string $jam = '08:00:00'): void
{
    Carbon::setTestNow(Carbon::parse("{$tanggal} {$jam}"));
}

function akun(Peran $peran, ?Guru $guru = null): User
{
    $user = User::factory()->create();
    $user->assignRole($peran->value);
    $guru?->update(['user_id' => $user->id]);

    return $user;
}

/**
 * Dunia uji presensi: jadwal Senin jam ke-1 X E-1 (Matematika, Budi), lima siswa di X E-1,
 * wali kelas X E-1 = Siti, satu sesi pada SENIN_UJI.
 *
 * @return array<string, mixed>
 */
function siapkanPresensi(): array
{
    $d = siapkanJadwal();
    waktuUji();

    $d['userBudi'] = akun(Peran::Guru, $d['budi']);
    $d['userSiti'] = akun(Peran::WaliKelas, $d['siti']);
    $d['userDewi'] = akun(Peran::Guru, $d['dewi']);

    WaliKelas::query()->create(['guru_id' => $d['siti']->id, 'kelas_id' => $d['k1']->id, 'tahun_ajaran_id' => $d['ta']->id]);

    $d['siswa'] = [];
    foreach (['Ani', 'Budi', 'Citra', 'Dodi', 'Eka'] as $i => $nama) {
        $s = Siswa::query()->create(['nama' => $nama, 'nisn' => '00000000'.str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT)]);
        Rombel::query()->create(['kelas_id' => $d['k1']->id, 'siswa_id' => $s->id, 'tanggal_mulai' => '2026-07-13']);
        $d['siswa'][$nama] = $s;
    }

    $d['jadwal'] = JadwalPelajaran::query()->create([
        'kelas_id' => $d['k1']->id, 'mata_pelajaran_id' => $d['mtk']->id, 'guru_id' => $d['budi']->id,
        'hari' => 1, 'jam_pelajaran_id' => $d['jam'][1]->id,
    ]);

    $d['sesi'] = SesiPembelajaran::query()->create([
        'jadwal_pelajaran_id' => $d['jadwal']->id, 'kelas_id' => $d['k1']->id, 'tanggal' => SENIN_UJI,
        'guru_id_aktual' => $d['budi']->id, 'status' => SesiPembelajaran::BELUM,
    ]);

    return $d;
}
