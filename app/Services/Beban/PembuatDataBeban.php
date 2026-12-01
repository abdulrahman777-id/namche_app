<?php

namespace App\Services\Beban;

use App\Actions\Sesi\BentukSesiHarian;
use App\Models\TahunAjaran;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;

/**
 * Membuat data FIKTIF dalam jumlah besar untuk uji beban dan uji performa agregat (PRD Fase 8), dan membersihkannya lagi.
 * Semua data memakai penanda: kelas "UJI …", guru NIK "BEBAN…", siswa NISN "B…", akun "beban…", mapel "UJI …".
 * Tidak berisi data pribadi sungguhan. Menolak berjalan di produksi kecuali dipaksa.
 */
class PembuatDataBeban
{
    public const PREFIKS_AKUN = 'beban';

    /**
     * @param  array{siswa?: int, guru?: int, kelas?: int, jam?: int, hari?: int, password?: string, paksa?: bool}  $opsi
     * @return array<string, int|string>
     */
    public function buat(array $opsi, ?callable $lapor = null): array
    {
        $lapor ??= static function (string $pesan): void {};
        $siswaJumlah = max(1, (int) ($opsi['siswa'] ?? 800));
        $kelasJumlah = max(1, (int) ($opsi['kelas'] ?? 24));
        $guruJumlah = max($kelasJumlah, (int) ($opsi['guru'] ?? 60)); // jadwal tanpa bentrok memerlukan guru >= kelas
        $jamJumlah = max(1, min(12, (int) ($opsi['jam'] ?? 8)));
        $hariJumlah = max(0, (int) ($opsi['hari'] ?? 0));
        $password = (string) ($opsi['password'] ?? 'BebanUji#2026');

        if (app()->isProduction() && ! ($opsi['paksa'] ?? false)) {
            throw new InvalidArgumentException('Data uji beban tidak boleh dibuat di produksi.');
        }
        if (DB::table('kelas')->where('nama', 'like', 'UJI %')->exists()) {
            throw new InvalidArgumentException('Data uji beban sudah ada. Jalankan beban:bersihkan lebih dulu.');
        }

        $sekarang = now()->toDateTimeString();
        $ta = TahunAjaran::aktif() ?? TahunAjaran::query()->create([
            'nama' => 'Uji Beban', 'tanggal_mulai' => now()->subYear()->toDateString(), 'tanggal_selesai' => now()->addYear()->toDateString(), 'aktif' => true,
        ]);

        // Jam pelajaran 1..N (dibuat bila belum ada).
        for ($u = 1; $u <= $jamJumlah; $u++) {
            $mulai = Carbon::createFromTime(7, 0)->addMinutes(($u - 1) * 45);
            DB::table('jam_pelajaran')->insertOrIgnore(['urutan' => $u, 'jam_mulai' => $mulai->format('H:i:s'), 'jam_selesai' => $mulai->copy()->addMinutes(45)->format('H:i:s'), 'jenis' => 'pelajaran', 'created_at' => $sekarang, 'updated_at' => $sekarang]);
        }
        $jamIds = DB::table('jam_pelajaran')->where('jenis', 'pelajaran')->where('urutan', '<=', $jamJumlah)->orderBy('urutan')->pluck('id')->all();

        // Mata pelajaran.
        $mapelBaris = [];
        for ($m = 1; $m <= 8; $m++) {
            $mapelBaris[] = ['nama' => "UJI Mapel {$m}", 'created_at' => $sekarang, 'updated_at' => $sekarang];
        }
        DB::table('mata_pelajaran')->insert($mapelBaris);
        $mapelIds = DB::table('mata_pelajaran')->where('nama', 'like', 'UJI Mapel %')->orderBy('id')->pluck('id')->all();

        // Kelas.
        $kelasBaris = [];
        for ($k = 1; $k <= $kelasJumlah; $k++) {
            $tingkat = 10 + ($k - 1) % 3;
            $kelasBaris[] = ['tahun_ajaran_id' => $ta->id, 'tingkat' => $tingkat, 'nama' => 'UJI '.['X', 'XI', 'XII'][$tingkat - 10]."-{$k}", 'created_at' => $sekarang, 'updated_at' => $sekarang];
        }
        DB::table('kelas')->insert($kelasBaris);
        $kelasIds = DB::table('kelas')->where('nama', 'like', 'UJI %')->orderBy('id')->pluck('id')->all();

        $hash = Hash::make($password);
        $peran = DB::table('roles')->whereIn('name', ['guru', 'siswa', 'kepala_sekolah'])->pluck('id', 'name');

        // Satu akun Kepala Sekolah untuk uji dashboard/supervisi (agregat atas seluruh riwayat).
        DB::table('users')->insert(['name' => 'Kepala Sekolah Uji', 'username' => self::PREFIKS_AKUN.'kepsek1', 'password' => $hash, 'tipe' => 'guru', 'must_change_password' => false, 'created_at' => $sekarang, 'updated_at' => $sekarang]);
        if (isset($peran['kepala_sekolah'])) {
            DB::table('model_has_roles')->insert(['role_id' => $peran['kepala_sekolah'], 'model_type' => 'App\\Models\\User', 'model_id' => DB::table('users')->where('username', self::PREFIKS_AKUN.'kepsek1')->value('id')]);
        }

        // Guru dan akun.
        $this->akun('guruan', $guruJumlah, 'guru', $hash, $peran['guru'] ?? null, $sekarang);
        $akunGuru = DB::table('users')->where('username', 'like', self::PREFIKS_AKUN.'guru%')->orderBy('id')->pluck('id')->all();
        $guruBaris = [];
        foreach ($akunGuru as $i => $uid) {
            $guruBaris[] = ['user_id' => $uid, 'nama' => 'Guru Uji '.($i + 1), 'nik' => 'BEBAN'.str_pad((string) ($i + 1), 6, '0', STR_PAD_LEFT), 'created_at' => $sekarang, 'updated_at' => $sekarang];
        }
        DB::table('guru')->insert($guruBaris);
        $guruIds = DB::table('guru')->where('nik', 'like', 'BEBAN%')->orderBy('id')->pluck('id')->all();

        // Siswa dan akun.
        $this->akun('siswa', $siswaJumlah, 'siswa', $hash, $peran['siswa'] ?? null, $sekarang);
        $akunSiswa = DB::table('users')->where('username', 'like', self::PREFIKS_AKUN.'siswa%')->orderBy('id')->pluck('id')->all();
        $siswaBaris = [];
        foreach ($akunSiswa as $i => $uid) {
            $siswaBaris[] = ['user_id' => $uid, 'nama' => 'Siswa Uji '.($i + 1), 'nisn' => 'B'.str_pad((string) ($i + 1), 9, '0', STR_PAD_LEFT), 'created_at' => $sekarang, 'updated_at' => $sekarang];
        }
        foreach (array_chunk($siswaBaris, 1000) as $potong) {
            DB::table('siswa')->insert($potong);
        }
        $siswaIds = DB::table('siswa')->where('nisn', 'like', 'B%')->orderBy('id')->pluck('id')->all();

        $anggota = []; // kelas_id => [siswa_id]
        $rombel = [];
        foreach ($siswaIds as $i => $sid) {
            $kelasId = $kelasIds[$i % $kelasJumlah];
            $anggota[$kelasId][] = $sid;
            $rombel[] = ['kelas_id' => $kelasId, 'siswa_id' => $sid, 'tanggal_mulai' => $ta->tanggal_mulai->toDateString(), 'created_at' => $sekarang, 'updated_at' => $sekarang];
        }
        foreach (array_chunk($rombel, 1000) as $potong) {
            DB::table('rombel')->insert($potong);
        }

        // Jadwal Senin–Jumat: guru berbeda untuk tiap kelas pada slot yang sama (jumlah guru >= kelas).
        $jadwal = [];
        foreach ([1, 2, 3, 4, 5] as $hari) {
            foreach ($jamIds as $j => $jamId) {
                foreach ($kelasIds as $k => $kelasId) {
                    $jadwal[] = [
                        'kelas_id' => $kelasId, 'mata_pelajaran_id' => $mapelIds[($k + $j + $hari) % count($mapelIds)],
                        'guru_id' => $guruIds[($k + ($hari * $jamJumlah + $j) * 3) % $guruJumlah], 'hari' => $hari, 'jam_pelajaran_id' => $jamId,
                        'created_at' => $sekarang, 'updated_at' => $sekarang,
                    ];
                }
            }
        }
        foreach (array_chunk($jadwal, 1000) as $potong) {
            DB::table('jadwal_pelajaran')->insert($potong);
        }
        $lapor(count($jadwal).' jadwal dibuat');

        // Riwayat presensi: $hariJumlah hari sekolah terakhir sebelum hari ini.
        $jadwalPerHari = DB::table('jadwal_pelajaran as j')->join('kelas as k', 'k.id', '=', 'j.kelas_id')->where('k.nama', 'like', 'UJI %')
            ->get(['j.id', 'j.kelas_id', 'j.guru_id', 'j.hari'])->groupBy('hari');

        mt_srand(20261207);
        $barisPresensi = 0;
        $hariDibuat = 0;
        $tanggal = now()->startOfDay();
        while ($hariDibuat < $hariJumlah) {
            $tanggal = $tanggal->copy()->subDay();
            if ($tanggal->isWeekend()) {
                continue;
            }
            $barisPresensi += $this->riwayatHari($tanggal, $jadwalPerHari[$tanggal->dayOfWeekIso] ?? collect(), $anggota);
            $hariDibuat++;
            if ($hariDibuat % 20 === 0) {
                $lapor("{$hariDibuat}/{$hariJumlah} hari riwayat ({$barisPresensi} baris presensi)");
            }
        }

        // Sesi hari ini (belum diisi) untuk skenario guru; akhir pekan tidak memiliki jadwal.
        $sesiHariIni = now()->isWeekend() ? 0 : app(BentukSesiHarian::class)->jalankan(now());

        return [
            'siswa' => $siswaJumlah, 'guru' => $guruJumlah, 'kelas' => $kelasJumlah, 'jam' => $jamJumlah, 'jadwal' => count($jadwal),
            'hari_riwayat' => $hariJumlah, 'baris_presensi' => $barisPresensi, 'sesi_hari_ini' => $sesiHariIni,
            'password' => $password,
        ];
    }

    /** @return array{kelas: int, siswa: int, guru: int, akun: int, presensi: int} jumlah baris yang dihapus */
    public function bersihkan(): array
    {
        $kelas = DB::table('kelas')->where('nama', 'like', 'UJI %')->pluck('id')->all();
        $sesi = DB::table('sesi_pembelajaran')->whereIn('kelas_id', $kelas)->select('id');

        $presensi = DB::table('presensi')->whereIn('sesi_id', $sesi)->delete();
        DB::table('jurnal_mengajar')->whereIn('sesi_id', $sesi)->delete();
        DB::table('sesi_pembelajaran')->whereIn('kelas_id', $kelas)->delete();
        DB::table('jadwal_pelajaran')->whereIn('kelas_id', $kelas)->delete();
        DB::table('rombel')->whereIn('kelas_id', $kelas)->delete();

        $siswaIds = DB::table('siswa')->where('nisn', 'like', 'B%')->pluck('id');
        DB::table('pengajuan_izin')->whereIn('siswa_id', $siswaIds)->delete();
        $siswa = DB::table('siswa')->where('nisn', 'like', 'B%')->delete();
        $guru = DB::table('guru')->where('nik', 'like', 'BEBAN%')->delete();
        DB::table('kelas')->whereIn('id', $kelas)->delete();
        DB::table('mata_pelajaran')->where('nama', 'like', 'UJI Mapel %')->delete();

        $akunIds = DB::table('users')->where('username', 'like', self::PREFIKS_AKUN.'%')->pluck('id');
        DB::table('model_has_roles')->where('model_type', 'App\\Models\\User')->whereIn('model_id', $akunIds)->delete();
        $akun = DB::table('users')->where('username', 'like', self::PREFIKS_AKUN.'%')->delete();

        return ['kelas' => count($kelas), 'siswa' => $siswa, 'guru' => $guru, 'akun' => $akun, 'presensi' => $presensi];
    }

    private function akun(string $jenis, int $jumlah, string $tipe, string $hash, ?int $peranId, string $sekarang): void
    {
        $awalan = self::PREFIKS_AKUN.($jenis === 'guruan' ? 'guru' : 'siswa');
        $baris = [];
        for ($i = 1; $i <= $jumlah; $i++) {
            $baris[] = ['name' => ($jenis === 'guruan' ? 'Guru Uji ' : 'Siswa Uji ').$i, 'username' => $awalan.$i, 'password' => $hash, 'tipe' => $tipe, 'must_change_password' => false, 'created_at' => $sekarang, 'updated_at' => $sekarang];
        }
        foreach (array_chunk($baris, 1000) as $potong) {
            DB::table('users')->insert($potong);
        }

        if ($peranId !== null) {
            $ids = DB::table('users')->where('username', 'like', $awalan.'%')->pluck('id');
            foreach ($ids->chunk(1000) as $potong) {
                DB::table('model_has_roles')->insert($potong->map(fn ($id) => ['role_id' => $peranId, 'model_type' => 'App\\Models\\User', 'model_id' => $id])->all());
            }
        }
    }

    /**
     * Satu hari riwayat: sesi selesai untuk setiap jadwal, presensi untuk setiap anggota kelas.
     *
     * @param  Collection<int, object>  $jadwal
     * @param  array<int, list<int>>  $anggota
     */
    private function riwayatHari(Carbon $tanggal, $jadwal, array $anggota): int
    {
        if ($jadwal->isEmpty()) {
            return 0;
        }

        $diisi = $tanggal->copy()->setTime(10, 0)->toDateTimeString();
        $sekarang = now()->toDateTimeString();
        $sesi = [];
        foreach ($jadwal as $j) {
            $sesi[] = ['jadwal_pelajaran_id' => $j->id, 'kelas_id' => $j->kelas_id, 'tanggal' => $tanggal->toDateString(), 'guru_id_aktual' => $j->guru_id, 'status' => 'selesai', 'diisi_pada' => $diisi, 'ditutup_pada' => $diisi, 'created_at' => $sekarang, 'updated_at' => $sekarang];
        }
        foreach (array_chunk($sesi, 1000) as $potong) {
            DB::table('sesi_pembelajaran')->insert($potong);
        }

        $sesiIds = DB::table('sesi_pembelajaran')->whereDate('tanggal', $tanggal->toDateString())->whereIn('jadwal_pelajaran_id', $jadwal->pluck('id'))->pluck('kelas_id', 'id');
        $baris = [];
        $jumlah = 0;
        foreach ($sesiIds as $sesiId => $kelasId) {
            foreach ($anggota[$kelasId] ?? [] as $siswaId) {
                $acak = mt_rand(1, 100);
                $status = $acak <= 93 ? 'hadir' : ($acak <= 95 ? 'terlambat' : ($acak <= 97 ? 'sakit' : ($acak <= 98 ? 'izin' : 'alpa')));
                $baris[] = ['sesi_id' => $sesiId, 'siswa_id' => $siswaId, 'status' => $status, 'created_at' => $sekarang, 'updated_at' => $sekarang];
                if (count($baris) >= 2000) {
                    DB::table('presensi')->insert($baris);
                    $jumlah += count($baris);
                    $baris = [];
                }
            }
        }
        if ($baris !== []) {
            DB::table('presensi')->insert($baris);
            $jumlah += count($baris);
        }

        return $jumlah;
    }
}
