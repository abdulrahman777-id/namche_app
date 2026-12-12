<?php

namespace App\Imports\Ruang;

use App\Enums\JenisImpor;
use App\Enums\JenisRuang;
use App\Enums\KondisiRuang;
use App\Imports\Dapodik\NamaKolom;
use App\Imports\ImporXlsxSederhana;
use App\Models\Ruang;

/**
 * Impor data ruang dari template Excel. Upsert berdasarkan nama ruang (tanpa peduli huruf besar/kecil);
 * mengimpor ulang berkas yang sama tidak mengubah data. Ruang yang tidak ada di berkas tidak dihapus.
 */
class ImporRuang extends ImporXlsxSederhana
{
    /** @var array<string, true> */
    private array $namaTerlihat = [];

    /** @var array<string, true> */
    private array $kodeTerlihat = [];

    protected function jenis(): JenisImpor
    {
        return JenisImpor::Ruang;
    }

    protected function kunciNama(): string
    {
        return 'nama ruang';
    }

    protected function mulai(): void
    {
        $this->namaTerlihat = [];
        $this->kodeTerlihat = [];
    }

    protected function prosesBaris(array $baris, int $nomor, bool $tulis): ?string
    {
        $ambil = fn (string $k) => NamaKolom::teks($baris[$k] ?? null);
        $nama = $ambil('nama ruang');
        if ($nama === null) {
            $this->catat($nomor, null, 'error', 'Nama ruang kosong.');

            return null;
        }
        $kunci = mb_strtolower($nama);
        if (isset($this->namaTerlihat[$kunci])) {
            $this->catat($nomor, $nama, 'error', "Nama ruang \"{$nama}\" muncul lebih dari sekali di berkas.");

            return null;
        }
        $this->namaTerlihat[$kunci] = true;

        $jenis = JenisRuang::cari($ambil('jenis ruang'));
        if ($jenis === null) {
            $this->catat($nomor, $nama, 'error', $ambil('jenis ruang') === null
                ? 'Jenis ruang kosong.'
                : 'Jenis ruang "'.$ambil('jenis ruang').'" tidak dikenal. Pilihan: '.implode(', ', JenisRuang::opsi()).'.');

            return null;
        }

        $kapasitas = null;
        $teksKapasitas = $ambil('kapasitas');
        if ($teksKapasitas !== null) {
            if (preg_match('/^\d{1,5}$/', $teksKapasitas) !== 1) {
                $this->catat($nomor, $nama, 'error', "Kapasitas \"{$teksKapasitas}\" harus angka bulat (jumlah orang).");

                return null;
            }
            $kapasitas = (int) $teksKapasitas;
        }

        $kode = $ambil('kode');
        if ($kode !== null) {
            $kodeKunci = mb_strtolower($kode);
            if (isset($this->kodeTerlihat[$kodeKunci])) {
                $this->catat($nomor, $nama, 'error', "Kode {$kode} muncul lebih dari sekali di berkas.");

                return null;
            }
            $this->kodeTerlihat[$kodeKunci] = true;
            $pemilik = Ruang::query()->whereRaw('lower(kode) = ?', [$kodeKunci])->first();
            if ($pemilik !== null && mb_strtolower($pemilik->nama) !== $kunci) {
                $this->catat($nomor, $nama, 'error', "Kode {$kode} sudah dipakai ruang \"{$pemilik->nama}\".");

                return null;
            }
        }

        $kondisi = null;
        if ($ambil('kondisi') !== null) {
            $kondisi = KondisiRuang::cari($ambil('kondisi'));
            if ($kondisi === null) {
                $this->catat($nomor, $nama, 'peringatan', 'Kondisi "'.$ambil('kondisi').'" tidak dikenal; diabaikan. Pilihan: '.implode(', ', KondisiRuang::opsi()).'.');
            }
        }

        $luas = null;
        if ($ambil('luas m2') !== null) {
            $teksLuas = str_replace(',', '.', (string) $ambil('luas m2'));
            if (is_numeric($teksLuas) && (float) $teksLuas >= 0 && (float) $teksLuas < 1000000) {
                $luas = round((float) $teksLuas, 2);
            } else {
                $this->catat($nomor, $nama, 'peringatan', 'Luas "'.$ambil('luas m2').'" bukan angka; diabaikan.');
            }
        }

        $ruang = Ruang::query()->whereRaw('lower(nama) = ?', [$kunci])->first() ?? new Ruang;
        $baru = ! $ruang->exists;
        $ruang->fill([
            'kode' => $kode,
            'nama' => $nama,
            'jenis' => $jenis,
            'kapasitas' => $kapasitas,
            'gedung_lantai' => $ambil('gedung lantai'),
            'kondisi' => $kondisi,
            'luas' => $luas,
            'keterangan' => $ambil('keterangan'),
        ]);
        if ($baru) {
            $ruang->aktif = true;
        }
        $berubah = $baru || $ruang->isDirty();

        if ($tulis && $berubah) {
            $ruang->save();
        }

        return $baru ? 'baru' : ($berubah ? 'berubah' : 'tetap');
    }
}
