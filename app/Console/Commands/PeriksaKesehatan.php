<?php

namespace App\Console\Commands;

use App\Services\Operasional\PemeriksaKesehatan;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class PeriksaKesehatan extends Command
{
    protected $signature = 'kesehatan:periksa {--perangkat : Panggil API Fonnte untuk memeriksa perangkat} {--json : Keluaran JSON} {--catat : Tulis peringatan/kegagalan ke log}';

    protected $description = 'Periksa kesehatan aplikasi (basis data, penjadwal, antrean, WhatsApp, disk). Kode keluar 1 bila ada yang gagal.';

    public function handle(PemeriksaKesehatan $pemeriksa): int
    {
        $hasil = $pemeriksa->periksa((bool) $this->option('perangkat'));
        $terburuk = PemeriksaKesehatan::terburuk($hasil);

        if ($this->option('json')) {
            $this->line(json_encode(['status' => $terburuk, 'pemeriksaan' => $hasil], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        } else {
            foreach ($hasil as $nama => $h) {
                $this->line(str_pad(strtoupper($h['status']), 11).str_pad($nama, 15).$h['pesan']);
            }
        }

        if ($this->option('catat') && $terburuk !== 'ok') {
            Log::log($terburuk === 'gagal' ? 'error' : 'warning', 'Pemeriksaan kesehatan: '.$terburuk, array_filter($hasil, fn ($h) => $h['status'] !== 'ok'));
        }

        return $terburuk === 'gagal' ? self::FAILURE : self::SUCCESS;
    }
}
