<?php

namespace App\Services\Operasional;

use App\Enums\StatusNotifikasi;
use App\Models\NotifikasiWa;
use App\Models\SesiPembelajaran;
use App\Services\Fonnte\KlienFonnte;
use App\Services\Fonnte\PengaturanFonnte;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Pemeriksaan kesehatan operasional (PRD bagian 7: peringatan bila antrean atau perangkat Fonnte bermasalah).
 * Tiap pemeriksaan mengembalikan [status, pesan] dengan status ok | peringatan | gagal.
 */
class PemeriksaKesehatan
{
    public const BATAS_ANTREAN_TERTUNDA_MENIT = 30;

    public const BATAS_DISK_PERSEN_KOSONG = 15;

    /** Isi sah folder public/ (tingkat atas). Selain ini dianggap asing: bisa halaman iklan/judi atau webshell yang diselipkan. */
    public const ISI_PUBLIK_SAH = [
        '.htaccess', '.well-known', 'build', 'css', 'favicon.ico', 'fonts', 'hot', 'icons', 'images', 'index.php',
        'js', 'manifest.webmanifest', 'offline.html', 'robots.txt', 'storage', 'sw.js',
    ];

    private const EKSTENSI_SKRIP = ['php', 'phtml', 'phar', 'pht', 'php3', 'php4', 'php5', 'php7', 'php8', 'phps'];

    public function __construct(private PengaturanFonnte $fonnte, private KlienFonnte $klien) {}

    /**
     * @return array<string, array{status: string, pesan: string}>
     */
    public function periksa(bool $cekPerangkat = false): array
    {
        $hasil = [];
        foreach ([
            'database' => fn () => $this->database(),
            'penjadwal' => fn () => $this->penjadwal(),
            'antrean' => fn () => $this->antrean(),
            'pekerja_gagal' => fn () => $this->pekerjaGagal(),
            'sesi_hari_ini' => fn () => $this->sesiHariIni(),
            'whatsapp' => fn () => $this->whatsapp($cekPerangkat),
            'disk' => fn () => $this->disk(),
            'berkas_publik' => fn () => $this->berkasPublik(),
        ] as $nama => $cek) {
            try {
                [$status, $pesan] = $cek();
            } catch (Throwable $e) {
                [$status, $pesan] = ['gagal', 'Pemeriksaan galat: '.$e->getMessage()];
            }
            $hasil[$nama] = ['status' => $status, 'pesan' => $pesan];
        }

        return $hasil;
    }

    /** @param  array<string, array{status: string, pesan: string}>  $hasil */
    public static function terburuk(array $hasil): string
    {
        $statuses = array_column($hasil, 'status');

        return in_array('gagal', $statuses, true) ? 'gagal' : (in_array('peringatan', $statuses, true) ? 'peringatan' : 'ok');
    }

    /** Dipanggil scheduler tiap menit sebagai detak jantung. */
    public static function catatDetak(): void
    {
        Cache::put('penjadwal:detak', now()->timestamp, 3600);
    }

    /** @return array{0: string, 1: string} */
    private function database(): array
    {
        DB::select('select 1');

        return ['ok', 'Basis data dapat dijangkau.'];
    }

    /** @return array{0: string, 1: string} */
    private function penjadwal(): array
    {
        $detak = Cache::get('penjadwal:detak');
        if ($detak === null) {
            return ['peringatan', 'Belum ada detak penjadwal (cron schedule:run belum berjalan atau baru dimulai).'];
        }
        $menit = (int) floor((now()->timestamp - (int) $detak) / 60);

        return $menit > 5 ? ['gagal', "Penjadwal terakhir berjalan {$menit} menit lalu: periksa cron."] : ['ok', 'Penjadwal berjalan.'];
    }

    /** @return array{0: string, 1: string} */
    private function antrean(): array
    {
        $tertunda = NotifikasiWa::query()->where('status', StatusNotifikasi::Menunggu->value)
            ->where('dijadwalkan_pada', '<', now()->subMinutes(self::BATAS_ANTREAN_TERTUNDA_MENIT))->count();
        $pekerjaan = DB::table('jobs')->count();
        $tertua = DB::table('jobs')->min('created_at');
        $umurMenit = $tertua ? (int) floor((now()->timestamp - (int) $tertua) / 60) : 0;

        if ($pekerjaan > 0 && $umurMenit > 15) {
            return ['gagal', "Ada {$pekerjaan} pekerjaan antrean, tertua {$umurMenit} menit: periksa worker (supervisor)."];
        }

        return $tertunda > 0 && $this->fonnte->siapKirim() && $this->fonnte->dalamJamKirim()
            ? ['peringatan', "{$tertunda} pesan WhatsApp tertunda lebih dari ".self::BATAS_ANTREAN_TERTUNDA_MENIT.' menit.']
            : ['ok', "Antrean {$pekerjaan} pekerjaan; {$tertunda} pesan WhatsApp tertunda."];
    }

    /** @return array{0: string, 1: string} */
    private function pekerjaGagal(): array
    {
        $gagal = DB::table('failed_jobs')->where('failed_at', '>=', now()->subDay())->count();

        return $gagal > 0 ? ['peringatan', "{$gagal} pekerjaan gagal dalam 24 jam terakhir (lihat failed_jobs)."] : ['ok', 'Tidak ada pekerjaan gagal 24 jam terakhir.'];
    }

    /** @return array{0: string, 1: string} */
    private function sesiHariIni(): array
    {
        if (now()->isWeekend() || now()->format('H:i') < '06:00') {
            return ['ok', 'Bukan waktunya memeriksa pembentukan sesi.'];
        }
        $jadwalHari = DB::table('jadwal_pelajaran')->where('hari', now()->dayOfWeekIso)->exists();
        $libur = DB::table('hari_libur')->whereDate('tanggal', now()->toDateString())->exists();
        $sesi = SesiPembelajaran::query()->whereDate('tanggal', now()->toDateString())->count();

        return $jadwalHari && ! $libur && $sesi === 0
            ? ['gagal', 'Tidak ada sesi pembelajaran hari ini padahal ada jadwal: jalankan "php artisan sesi:bentuk".']
            : ['ok', "{$sesi} sesi hari ini."];
    }

    /** @return array{0: string, 1: string} */
    private function whatsapp(bool $cekPerangkat): array
    {
        if (! $this->fonnte->adaToken()) {
            return ['peringatan', 'Token Fonnte belum diisi (notifikasi WhatsApp belum aktif).'];
        }
        if (! $this->fonnte->aktif()) {
            return ['peringatan', 'Pengiriman WhatsApp dinonaktifkan di pengaturan.'];
        }
        $gagal = NotifikasiWa::query()->where('status', StatusNotifikasi::Gagal->value)->where('updated_at', '>=', now()->subDay())->count();
        if (! $cekPerangkat) {
            return $gagal > 0 ? ['peringatan', "{$gagal} pesan WhatsApp gagal dalam 24 jam terakhir."] : ['ok', 'Token terisi; perangkat tidak diperiksa (gunakan --perangkat).'];
        }

        $status = $this->klien->statusPerangkat();

        return $status['ok'] && $status['terhubung']
            ? ['ok', 'Perangkat Fonnte terhubung'.($status['kuota'] !== null ? ", kuota {$status['kuota']}" : '').'.']
            : ['gagal', 'Perangkat Fonnte bermasalah: '.$status['pesan']];
    }

    /** @return array{0: string, 1: string} */
    private function disk(): array
    {
        $jalur = storage_path();
        $kosong = @disk_free_space($jalur);
        $total = @disk_total_space($jalur);
        if ($kosong === false || $total === false || $total <= 0) {
            return ['peringatan', 'Ruang disk tidak dapat dibaca.'];
        }
        $persen = round($kosong / $total * 100, 1);

        return $persen < self::BATAS_DISK_PERSEN_KOSONG
            ? ['peringatan', "Ruang disk kosong tinggal {$persen}%."]
            : ['ok', "Ruang disk kosong {$persen}%."];
    }

    /**
     * Deteksi dini berkas asing di public/: situs yang diretas biasanya disusupi halaman "doorway" judi/iklan
     * atau skrip PHP tambahan. Aplikasi ini hanya punya index.php sebagai satu-satunya skrip PHP publik.
     *
     * @return array{0: string, 1: string}
     */
    private function berkasPublik(): array
    {
        $akar = public_path();
        if (! is_dir($akar)) {
            return ['peringatan', 'Folder public tidak dapat dibaca.'];
        }

        $asing = [];
        foreach (scandir($akar) ?: [] as $nama) {
            if ($nama !== '.' && $nama !== '..' && ! in_array($nama, self::ISI_PUBLIK_SAH, true)) {
                $asing[] = $nama;
            }
        }

        $skrip = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($akar, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::LEAVES_ONLY,
        );
        foreach ($iterator as $berkas) {
            /** @var \SplFileInfo $berkas */
            if (! $berkas->isFile() || is_link($berkas->getPathname())) {
                continue;
            }
            $relatif = ltrim(substr($berkas->getPathname(), strlen($akar)), DIRECTORY_SEPARATOR);
            if ($relatif !== 'index.php' && in_array(strtolower($berkas->getExtension()), self::EKSTENSI_SKRIP, true)) {
                $skrip[] = $relatif;
            }
        }

        if ($skrip !== []) {
            return ['gagal', 'Skrip PHP tak dikenal di public/: '.implode(', ', array_slice($skrip, 0, 5)).'. Periksa segera (kemungkinan peretasan).'];
        }
        if ($asing !== []) {
            return ['peringatan', 'Berkas/folder tak dikenal di public/: '.implode(', ', array_slice($asing, 0, 5)).'. Pastikan itu memang milik Anda.'];
        }

        return ['ok', 'Isi folder public sesuai yang diharapkan.'];
    }
}
