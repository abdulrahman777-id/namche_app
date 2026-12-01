<?php

namespace App\Console\Commands;

use App\Services\Beban\PembuatDataBeban;
use Illuminate\Console\Command;
use InvalidArgumentException;

class SiapkanDataBeban extends Command
{
    protected $signature = 'beban:siapkan
        {--siswa=800 : Jumlah siswa (akun bebansiswa1..N)}
        {--guru=60 : Jumlah guru (akun bebanguru1..N; minimal sebanyak kelas)}
        {--kelas=24 : Jumlah kelas}
        {--jam=8 : Jam pelajaran per hari}
        {--hari=0 : Hari sekolah riwayat presensi (±170 hari x 1.300 siswa x 6 jam ≈ 1,3 juta baris)}
        {--password=BebanUji#2026 : Password semua akun uji}
        {--paksa : Izinkan di produksi (jangan)}';

    protected $description = 'Buat data FIKTIF untuk uji beban dan uji performa agregat (jangan di produksi)';

    public function handle(PembuatDataBeban $pembuat): int
    {
        try {
            $hasil = $pembuat->buat([
                'siswa' => (int) $this->option('siswa'), 'guru' => (int) $this->option('guru'), 'kelas' => (int) $this->option('kelas'),
                'jam' => (int) $this->option('jam'), 'hari' => (int) $this->option('hari'),
                'password' => (string) $this->option('password'), 'paksa' => (bool) $this->option('paksa'),
            ], fn (string $pesan) => $this->line($pesan));
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info('Data uji beban siap.');
        foreach ($hasil as $kunci => $nilai) {
            $this->line(str_pad($kunci, 16).' '.($kunci === 'password' ? '(sesuai opsi --password)' : $nilai));
        }
        $this->line('Akun: bebansiswa1..'.$hasil['siswa'].', bebanguru1..'.$hasil['guru']);
        if ((int) $hasil['sesi_hari_ini'] === 0) {
            $this->warn('Tidak ada sesi hari ini (akhir pekan?). Jalankan "php artisan sesi:bentuk" pada hari sekolah sebelum menguji skenario guru.');
        }

        return self::SUCCESS;
    }
}
