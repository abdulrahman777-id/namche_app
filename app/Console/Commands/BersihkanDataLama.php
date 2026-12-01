<?php

namespace App\Console\Commands;

use App\Services\PengaturanSekolah;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Retensi data operasional (UU PDP: simpan seperlunya). Log pengiriman WhatsApp dan kode verifikasi kedaluwarsa dihapus;
 * data akademik (presensi, jurnal, izin) dan audit log TIDAK pernah dihapus oleh perintah ini.
 */
class BersihkanDataLama extends Command
{
    protected $signature = 'data:bersihkan {--retensi-wa= : Hari simpan log WhatsApp (bawaan pengaturan wa.retensi_hari = 90)}';

    protected $description = 'Hapus log pengiriman WhatsApp lama, kode verifikasi kedaluwarsa, dan pekerjaan gagal lama';

    public function handle(PengaturanSekolah $pengaturan): int
    {
        $hari = max(7, (int) ($this->option('retensi-wa') ?: $pengaturan->angka('wa.retensi_hari', 90)));

        $wa = DB::table('notifikasi_wa')->whereIn('status', ['terkirim', 'gagal'])->where('updated_at', '<', now()->subDays($hari))->delete();
        $kode = DB::table('verifikasi_wa')->where('kedaluwarsa_pada', '<', now()->subDay())->delete();
        $reset = DB::table('reset_password_wa')->where('kedaluwarsa_pada', '<', now()->subDay())->delete();
        $gagal = DB::table('failed_jobs')->where('failed_at', '<', now()->subDays(30))->delete();

        $this->info("Dihapus: notifikasi_wa={$wa} (>{$hari} hari), verifikasi_wa={$kode}, reset_password_wa={$reset}, failed_jobs={$gagal}.");

        return self::SUCCESS;
    }
}
