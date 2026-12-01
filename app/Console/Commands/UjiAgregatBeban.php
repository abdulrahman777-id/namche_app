<?php

namespace App\Console\Commands;

use App\Models\Siswa;
use App\Models\User;
use App\Services\Bk\PolaKetidakhadiran;
use App\Services\Dashboard\DasborKehadiran;
use App\Services\Presensi\RiwayatPresensiSiswa;
use App\Services\Supervisi\SupervisiSesi;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Mengukur waktu dan jumlah kueri halaman agregat pada data uji beban (setelah beban:siapkan --hari=…). */
class UjiAgregatBeban extends Command
{
    protected $signature = 'beban:agregat {--batas=2000 : Batas waktu (ms) per pengukuran; gagal bila terlampaui} {--ulang=3 : Pengulangan, nilai terbaik dan terburuk dilaporkan}';

    protected $description = 'Ukur performa dashboard, supervisi, BK, dan riwayat presensi pada data uji beban';

    public function handle(DasborKehadiran $dasbor, SupervisiSesi $supervisi, PolaKetidakhadiran $pola, RiwayatPresensiSiswa $riwayat): int
    {
        $kepsek = User::query()->where('username', 'bebankepsek1')->first();
        if (! $kepsek) {
            $this->error('Akun bebankepsek1 tidak ada. Jalankan beban:siapkan lebih dulu.');

            return self::FAILURE;
        }

        $presensi = DB::table('presensi')->count();
        $this->info('Baris presensi: '.number_format($presensi, 0, ',', '.'));

        $hariIni = now()->startOfDay();
        $siswa = Siswa::query()->where('nisn', 'like', 'B%')->first();
        $kelasId = (int) DB::table('kelas')->where('nama', 'like', 'UJI %')->value('id');

        $uji = [
            'Dashboard: hari ini' => fn () => $dasbor->ambil($kepsek, ['periode' => 'hari']),
            'Dashboard: minggu ini' => fn () => $dasbor->ambil($kepsek, ['periode' => 'minggu']),
            'Dashboard: bulan ini' => fn () => $dasbor->ambil($kepsek, ['periode' => 'bulan']),
            'Dashboard: tahun ajaran (seluruh riwayat)' => fn () => $dasbor->ambil($kepsek, ['periode' => 'tahun']),
            'Supervisi: hitung kategori 30 hari' => fn () => $supervisi->hitung($hariIni->copy()->subDays(29), $hariIni, null, null),
            'Supervisi: halaman daftar' => fn () => $supervisi->halaman($hariIni->copy()->subDays(29), $hariIni, null, null, null),
            'BK: pola satu kelas 30 hari' => fn () => $pola->untukKelas([$kelasId], $hariIni->copy()->subDays(29), $hariIni),
            'Siswa: riwayat presensi bulan ini' => fn () => $riwayat->bulan($siswa, Carbon::now()),
        ];

        $batas = (float) $this->option('batas');
        $ulang = max(1, (int) $this->option('ulang'));
        $baris = [];
        $gagal = false;

        foreach ($uji as $nama => $jalankan) {
            $waktu = [];
            $kueri = 0;
            for ($i = 0; $i < $ulang; $i++) {
                DB::flushQueryLog();
                DB::enableQueryLog();
                $mulai = microtime(true);
                $jalankan();
                $waktu[] = (microtime(true) - $mulai) * 1000;
                $kueri = count(DB::getQueryLog());
                DB::disableQueryLog();
            }
            $terburuk = max($waktu);
            $gagal = $gagal || $terburuk > $batas;
            $baris[] = [$nama, round(min($waktu)), round($terburuk), $kueri, $terburuk > $batas ? 'LAMBAT' : 'ok'];
        }

        $this->table(['Pengukuran', 'terbaik (ms)', 'terburuk (ms)', 'kueri', ''], $baris);
        $this->line($gagal ? "GAGAL: ada pengukuran > {$batas} ms." : 'LULUS: semua dalam batas.');

        return $gagal ? self::FAILURE : self::SUCCESS;
    }
}
