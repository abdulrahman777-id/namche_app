<?php

namespace App\Services\Fonnte;

use App\Enums\KejadianWa;
use App\Enums\StatusNotifikasi;
use App\Models\NotifikasiWa;
use App\Models\OrangTua;
use App\Models\PengajuanIzin;
use App\Models\Siswa;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;

/** Memasukkan pesan ke antrean notifikasi_wa (FR-15). Pengiriman dilakukan worker, bukan di sini. */
class AntreanWa
{
    public function __construct(private PengaturanFonnte $pengaturan, private TemplatPesan $templat) {}

    /**
     * @param  array<string, scalar|null>  $data  nilai placeholder templat
     * @param  string|null  $kunci  kunci pencegah ganda; digabung dengan nomor tujuan
     */
    public function antre(
        KejadianWa $kejadian,
        ?string $nomor,
        array $data,
        ?Siswa $siswa = null,
        ?PengajuanIzin $izin = null,
        ?string $kunci = null,
        ?Carbon $jadwal = null,
    ): ?NotifikasiWa {
        if (! $this->pengaturan->aktif() || ! $this->templat->aktif($kejadian)) {
            return null;
        }

        $target = NomorWa::normalisasi($nomor, $this->pengaturan->kodeNegara());
        if ($target === null) {
            return null;
        }

        $kunciUnik = $kunci === null ? null : mb_substr($kunci.':'.$target, 0, 120);
        if ($kunciUnik !== null && NotifikasiWa::query()->where('kunci_unik', $kunciUnik)->exists()) {
            return null;
        }

        try {
            return NotifikasiWa::query()->create([
                'kejadian' => $kejadian,
                'target' => $target,
                'pesan' => $this->templat->render($kejadian, $data),
                'status' => StatusNotifikasi::Menunggu,
                'percobaan' => 0,
                'dijadwalkan_pada' => $jadwal ?? now(),
                'siswa_id' => $siswa?->id,
                'pengajuan_izin_id' => $izin?->id,
                'kunci_unik' => $kunciUnik,
            ]);
        } catch (UniqueConstraintViolationException) {
            return null; // pesan yang sama sudah diantrekan oleh proses lain
        }
    }

    /**
     * Kirim ke setiap nomor orang tua yang TERVERIFIKASI (FR-16).
     *
     * @param  array<string, scalar|null>  $data
     * @return int jumlah pesan yang diantrekan
     */
    public function antreKeOrangTua(KejadianWa $kejadian, Siswa $siswa, array $data, ?string $kunci = null, ?PengajuanIzin $izin = null): int
    {
        $jumlah = 0;
        foreach ($this->nomorOrangTua([$siswa->id])[$siswa->id] ?? [] as $nomor) {
            $jumlah += $this->antre($kejadian, $nomor, $data, $siswa, $izin, $kunci) !== null ? 1 : 0;
        }

        return $jumlah;
    }

    /**
     * Nomor terverifikasi per siswa (unik per siswa).
     *
     * @param  list<int>  $siswaIds
     * @return array<int, list<string>>
     */
    public function nomorOrangTua(array $siswaIds): array
    {
        $hasil = [];
        $baris = OrangTua::query()
            ->whereIn('siswa_id', $siswaIds)
            ->whereNotNull('no_wa')->whereNotNull('no_wa_terverifikasi_pada')
            ->orderBy('id')->get(['siswa_id', 'no_wa']);

        foreach ($baris as $b) {
            $nomor = NomorWa::normalisasi($b->no_wa, $this->pengaturan->kodeNegara());
            if ($nomor !== null) {
                $hasil[(int) $b->siswa_id][$nomor] = $nomor;
            }
        }

        return array_map('array_values', $hasil);
    }
}
