<?php

namespace App\Console\Commands;

use App\Services\DataInduk\PemeriksaKelengkapanData;
use Illuminate\Console\Command;

class PeriksaKelengkapanData extends Command
{
    protected $signature = 'data:periksa {--json : Keluaran JSON}';

    protected $description = 'Periksa kelengkapan data master (hanya membaca). Kode keluar 1 bila ada temuan tingkat "perlu".';

    public function handle(PemeriksaKelengkapanData $pemeriksa): int
    {
        $hasil = $pemeriksa->periksa();
        $r = PemeriksaKelengkapanData::ringkas($hasil);

        if ($this->option('json')) {
            $this->line(json_encode(['ringkasan' => $r, 'pemeriksaan' => $hasil], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        } else {
            foreach ($hasil as $h) {
                $tanda = $h['jumlah'] === 0 ? 'BAIK ' : ($h['tingkat'] === 'perlu' ? 'PERLU' : 'SARAN');
                $this->line("{$tanda} [{$h['kelompok']}] ".($h['jumlah'] === 0 ? 'Tidak ada temuan: ' : '')."{$h['judul']}".($h['jumlah'] > 0 ? " ({$h['jumlah']})" : ''));
                if ($h['jumlah'] > 0 && $h['contoh'] !== []) {
                    $this->line('        '.implode(', ', $h['contoh']).($h['jumlah'] > count($h['contoh']) ? ', ...' : ''));
                }
            }
            $this->newLine();
            $this->line("Perlu diperbaiki: {$r['perlu']} · Saran: {$r['saran']} · Baik: {$r['baik']}");
        }

        return $r['perlu'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
