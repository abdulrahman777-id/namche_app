<?php

namespace App\Imports\Kalender;

use App\Actions\Kalender\SinkronkanKalender;
use App\Enums\JenisImpor;
use App\Imports\Dapodik\NamaKolom;
use App\Imports\Dapodik\PembacaDapodik;
use App\Imports\ImporXlsxSederhana;
use App\Models\KalenderAkademik;

/**
 * Impor kalender pendidikan. Entri dikenali dari nama (tanpa peduli huruf besar/kecil) + tanggal mulai;
 * mengimpor ulang berkas yang sama tidak mengubah data. Saat diterapkan, libur dan kegiatan yang meniadakan KBM
 * langsung dijabarkan ke Hari libur.
 */
class ImporKalender extends ImporXlsxSederhana
{
    /** @var array<string, true> */
    private array $terlihat = [];

    public function __construct(PembacaDapodik $pembaca, private SinkronkanKalender $sinkron)
    {
        parent::__construct($pembaca);
    }

    protected function jenis(): JenisImpor
    {
        return JenisImpor::Kalender;
    }

    protected function kunciNama(): string
    {
        return 'kegiatan';
    }

    protected function mulai(): void
    {
        $this->terlihat = [];
    }

    protected function prosesBaris(array $baris, int $nomor, bool $tulis): ?string
    {
        $nama = NamaKolom::teks($baris['kegiatan'] ?? null);
        if ($nama === null) {
            $this->catat($nomor, null, 'error', 'Nama kegiatan kosong.');

            return null;
        }
        if (mb_strlen($nama) > 255) {
            $this->catat($nomor, mb_substr($nama, 0, 40).'…', 'error', 'Nama kegiatan terlalu panjang (maksimal 255 karakter).');

            return null;
        }

        $teksMulai = NamaKolom::teks($baris['tanggal mulai'] ?? null);
        $mulai = NamaKolom::tanggal($baris['tanggal mulai'] ?? null);
        if ($mulai === null) {
            $this->catat($nomor, $nama, 'error', $teksMulai === null ? 'Tanggal mulai kosong.' : "Tanggal mulai \"{$teksMulai}\" tidak terbaca (gunakan dd-mm-yyyy).");

            return null;
        }

        $selesai = null;
        $teksSelesai = NamaKolom::teks($baris['tanggal selesai'] ?? null);
        if ($teksSelesai !== null) {
            $selesai = NamaKolom::tanggal($baris['tanggal selesai']);
            if ($selesai === null) {
                $this->catat($nomor, $nama, 'error', "Tanggal selesai \"{$teksSelesai}\" tidak terbaca (gunakan dd-mm-yyyy).");

                return null;
            }
            if ($selesai < $mulai) {
                $this->catat($nomor, $nama, 'error', 'Tanggal selesai harus sama dengan atau setelah tanggal mulai.');

                return null;
            }
            if ($selesai === $mulai) {
                $selesai = null;
            }
        }

        $teksJenis = NamaKolom::teks($baris['jenis'] ?? null);
        $jenis = $teksJenis === null ? null : array_search(mb_strtolower($teksJenis), array_map('mb_strtolower', KalenderAkademik::opsiJenis()), true);
        if ($jenis === null || $jenis === false) {
            $this->catat($nomor, $nama, 'error', $teksJenis === null ? 'Jenis kosong.' : "Jenis \"{$teksJenis}\" tidak dikenal. Pilihan: Libur, Kegiatan.");

            return null;
        }

        $teksKbm = NamaKolom::teks($baris['meniadakan kbm'] ?? null);
        $meniadakan = $jenis === KalenderAkademik::LIBUR || ($teksKbm !== null && in_array(mb_strtolower($teksKbm), ['ya', 'y', 'iya', 'true', '1'], true));
        if ($teksKbm !== null && ! in_array(mb_strtolower($teksKbm), ['ya', 'y', 'iya', 'true', '1', 'tidak', 'tdk', 't', 'false', '0'], true)) {
            $this->catat($nomor, $nama, 'peringatan', "Meniadakan KBM \"{$teksKbm}\" tidak dikenal; dianggap Tidak. Pilihan: Ya, Tidak.");
        }

        $kunci = mb_strtolower($nama).'|'.$mulai;
        if (isset($this->terlihat[$kunci])) {
            $this->catat($nomor, $nama, 'error', "\"{$nama}\" dengan tanggal mulai yang sama muncul lebih dari sekali di berkas.");

            return null;
        }
        $this->terlihat[$kunci] = true;

        $entri = KalenderAkademik::query()->whereDate('tanggal_mulai', $mulai)->whereRaw('lower(nama) = ?', [mb_strtolower($nama)])->first() ?? new KalenderAkademik;
        $baru = ! $entri->exists;
        $entri->fill(['nama' => $nama, 'tanggal_mulai' => $mulai, 'tanggal_selesai' => $selesai, 'jenis' => $jenis, 'meniadakan_kbm' => $meniadakan]);
        $berubah = $baru || $entri->isDirty();

        if ($tulis && $berubah) {
            $entri->save();
            $this->sinkron->terapkan($entri);
        }

        return $baru ? 'baru' : ($berubah ? 'berubah' : 'tetap');
    }
}
