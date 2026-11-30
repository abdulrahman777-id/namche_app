<?php

namespace App\Services\Presensi;

use App\Models\SesiPembelajaran;
use App\Services\PengaturanSekolah;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/** Kapan guru boleh mengisi presensi: pada hari sesi sampai H+N (bawaan H+1). Setelah itu hanya wali kelas. */
class JendelaPengisian
{
    public function __construct(private PengaturanSekolah $pengaturan) {}

    public function batasHari(): int
    {
        return max(0, $this->pengaturan->angka('presensi.batas_isi_hari', 1));
    }

    /** Tanggal terakhir guru boleh mengisi sesi ini. */
    public function batasAkhir(SesiPembelajaran $sesi): Carbon
    {
        return $sesi->tanggal->copy()->startOfDay()->addDays($this->batasHari());
    }

    public function bisaDiisiGuru(SesiPembelajaran $sesi, ?CarbonInterface $sekarang = null): bool
    {
        return $this->alasanTertutup($sesi, $sekarang) === null;
    }

    /** null bila jendela terbuka; selain itu pesan alasannya. */
    public function alasanTertutup(SesiPembelajaran $sesi, ?CarbonInterface $sekarang = null): ?string
    {
        $hariIni = Carbon::parse($sekarang ?? now())->startOfDay();

        if ($hariIni->lt($sesi->tanggal->copy()->startOfDay())) {
            return 'Sesi ini belum berlangsung; presensi baru dapat diisi pada hari sesi.';
        }

        if ($hariIni->gt($this->batasAkhir($sesi))) {
            return 'Batas pengisian oleh guru sudah lewat ('.$this->batasAkhir($sesi)->format('d-m-Y').'). Koreksi dilakukan oleh wali kelas.';
        }

        return null;
    }
}
