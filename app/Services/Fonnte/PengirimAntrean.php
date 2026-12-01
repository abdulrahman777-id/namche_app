<?php

namespace App\Services\Fonnte;

use App\Actions\Audit\CatatAudit;
use App\Enums\KejadianWa;
use App\Enums\StatusNotifikasi;
use App\Models\NotifikasiWa;
use Closure;

/**
 * Worker pengirim (FR-15): mengambil pesan jatuh tempo, mengirim lewat Fonnte dengan jeda acak,
 * dan hanya pada jam kirim yang diizinkan (kecuali kode verifikasi). Gagal sementara dicoba ulang
 * dengan jeda bertahap; gagal permanen atau percobaan habis ditandai gagal.
 */
class PengirimAntrean
{
    /** Jeda coba ulang (menit) setelah percobaan ke-1, ke-2, dst. */
    private const BACKOFF = [5, 15, 60, 180];

    /** Pesan "mengirim" yang tertinggal (proses mati) dikembalikan ke antrean setelah menit ini. */
    private const BASI_MENIT = 10;

    /** @var Closure(int): void */
    private Closure $tidur;

    public function __construct(private KlienFonnte $klien, private PengaturanFonnte $pengaturan, private CatatAudit $audit)
    {
        $this->tidur = static function (int $milidetik): void {
            usleep($milidetik * 1000);
        };
    }

    /** Untuk pengujian: ganti fungsi tidur agar tes tidak menunggu. @param  Closure(int): void  $tidur */
    public function gunakanTidur(Closure $tidur): static
    {
        $this->tidur = $tidur;

        return $this;
    }

    /**
     * @param  int  $maksDetik  batas lama satu putaran
     * @return array{terkirim: int, gagal: int, tertahan: bool}
     */
    public function proses(int $maksDetik = 45): array
    {
        $hasil = ['terkirim' => 0, 'gagal' => 0, 'tertahan' => false];

        if (! $this->pengaturan->siapKirim()) {
            return $hasil;
        }

        NotifikasiWa::query()->where('status', StatusNotifikasi::Mengirim->value)
            ->where('updated_at', '<', now()->subMinutes(self::BASI_MENIT))
            ->update(['status' => StatusNotifikasi::Menunggu->value]);

        $mulai = microtime(true);
        $adaSebelumnya = false;

        while (microtime(true) - $mulai < $maksDetik) {
            $pesan = $this->ambilBerikut();
            if ($pesan === null) {
                break;
            }

            $verifikasi = $pesan->kejadian->mendesak();
            if ($adaSebelumnya && ! $verifikasi) {
                [$min, $maks] = $this->pengaturan->jeda();
                ($this->tidur)(random_int($min * 1000, $maks * 1000));
            }

            $hasilKirim = $this->klien->kirim($pesan->target, $pesan->pesan);
            $adaSebelumnya = true;

            switch ($this->catat($pesan, $hasilKirim)) {
                case StatusNotifikasi::Terkirim:
                    $hasil['terkirim']++;
                    break;
                case StatusNotifikasi::Gagal:
                    $hasil['gagal']++;
                    break;
                default:
                    if ($hasilKirim->jenis === HasilKirim::TERTAHAN) {
                        $hasil['tertahan'] = true;
                        break 2; // masalah konfigurasi/perangkat: hentikan putaran, jangan menghabiskan pesan lain
                    }
            }
        }

        return $hasil;
    }

    /** Klaim atomik satu pesan jatuh tempo agar dua proses tidak mengirim pesan yang sama. */
    private function ambilBerikut(): ?NotifikasiWa
    {
        $dalamJam = $this->pengaturan->dalamJamKirim();

        for ($i = 0; $i < 5; $i++) {
            $kandidat = NotifikasiWa::query()
                ->where('status', StatusNotifikasi::Menunggu->value)
                ->where('dijadwalkan_pada', '<=', now())
                ->when(! $dalamJam, fn ($q) => $q->whereIn('kejadian', [KejadianWa::Verifikasi->value, KejadianWa::ResetPassword->value]))
                // Kode verifikasi paling dulu; pengumuman massal paling akhir agar tidak menunda kabar alpa/izin.
                ->orderByRaw("case kejadian when 'verifikasi' then 0 when 'reset_password' then 0 when 'pengumuman' then 2 else 1 end")
                ->orderBy('dijadwalkan_pada')->orderBy('id')
                ->first();

            if ($kandidat === null) {
                return null;
            }

            $diklaim = NotifikasiWa::query()->whereKey($kandidat->id)->where('status', StatusNotifikasi::Menunggu->value)
                ->update(['status' => StatusNotifikasi::Mengirim->value, 'updated_at' => now()]);

            if ($diklaim === 1) {
                return $kandidat->refresh();
            }
        }

        return null;
    }

    private function catat(NotifikasiWa $pesan, HasilKirim $hasil): StatusNotifikasi
    {
        $respons = $hasil->alasan !== null ? $hasil->alasan.' | '.$hasil->respons : $hasil->respons;

        if ($hasil->berhasil()) {
            $pesan->update([
                'status' => StatusNotifikasi::Terkirim, 'respons' => $respons,
                'percobaan' => $pesan->percobaan + 1, 'terkirim_pada' => now(),
            ]);

            return StatusNotifikasi::Terkirim;
        }

        if ($hasil->jenis === HasilKirim::TERTAHAN) {
            // Tidak menghabiskan percobaan: coba lagi setelah 15 menit.
            $pesan->update(['status' => StatusNotifikasi::Menunggu, 'respons' => $respons, 'dijadwalkan_pada' => now()->addMinutes(15)]);

            return StatusNotifikasi::Menunggu;
        }

        $percobaan = $pesan->percobaan + 1;
        if ($hasil->jenis === HasilKirim::GAGAL || $percobaan >= $this->pengaturan->maksPercobaan()) {
            $pesan->update(['status' => StatusNotifikasi::Gagal, 'respons' => $respons, 'percobaan' => $percobaan]);

            return StatusNotifikasi::Gagal;
        }

        $tunda = self::BACKOFF[min($percobaan - 1, count(self::BACKOFF) - 1)];
        $pesan->update([
            'status' => StatusNotifikasi::Menunggu, 'respons' => $respons,
            'percobaan' => $percobaan, 'dijadwalkan_pada' => now()->addMinutes($tunda),
        ]);

        return StatusNotifikasi::Menunggu;
    }

    /** Kirim ulang manual oleh admin untuk pesan gagal (FR-15, FR-17). */
    public function kirimUlang(NotifikasiWa $pesan): bool
    {
        if ($pesan->status !== StatusNotifikasi::Gagal) {
            return false;
        }

        $pesan->update(['status' => StatusNotifikasi::Menunggu, 'percobaan' => 0, 'dijadwalkan_pada' => now()]);
        $this->audit->jalankan('wa.kirim_ulang', $pesan, null, ['target' => $pesan->targetTersamar()]);

        return true;
    }
}
