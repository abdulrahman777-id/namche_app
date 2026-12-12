<?php

namespace App\Imports\MataPelajaran;

use App\Enums\JenisImpor;
use App\Imports\Dapodik\NamaKolom;
use App\Imports\ImporXlsxSederhana;
use App\Models\MataPelajaran;

/**
 * Impor mata pelajaran dari template Excel. Upsert berdasarkan nama (tanpa peduli huruf besar/kecil);
 * mengimpor ulang berkas yang sama tidak mengubah data. Yang tidak ada di berkas tidak dihapus.
 */
class ImporMataPelajaran extends ImporXlsxSederhana
{
    /** @var array<string, true> */
    private array $namaTerlihat = [];

    /** @var array<string, true> */
    private array $kodeTerlihat = [];

    protected function jenis(): JenisImpor
    {
        return JenisImpor::MataPelajaran;
    }

    protected function kunciNama(): string
    {
        return 'nama mata pelajaran';
    }

    protected function mulai(): void
    {
        $this->namaTerlihat = [];
        $this->kodeTerlihat = [];
    }

    protected function prosesBaris(array $baris, int $nomor, bool $tulis): ?string
    {
        $nama = NamaKolom::teks($baris['nama mata pelajaran'] ?? null);
        if ($nama === null) {
            $this->catat($nomor, null, 'error', 'Nama mata pelajaran kosong.');

            return null;
        }
        if (mb_strlen($nama) > 255) {
            $this->catat($nomor, mb_substr($nama, 0, 40).'…', 'error', 'Nama mata pelajaran terlalu panjang (maksimal 255 karakter).');

            return null;
        }
        $kunci = mb_strtolower($nama);
        if (isset($this->namaTerlihat[$kunci])) {
            $this->catat($nomor, $nama, 'error', "Mata pelajaran \"{$nama}\" muncul lebih dari sekali di berkas.");

            return null;
        }
        $this->namaTerlihat[$kunci] = true;

        $kode = NamaKolom::teks($baris['kode'] ?? null);
        if ($kode !== null) {
            if (mb_strlen($kode) > 30) {
                $this->catat($nomor, $nama, 'error', 'Kode terlalu panjang (maksimal 30 karakter).');

                return null;
            }
            $kodeKunci = mb_strtolower($kode);
            if (isset($this->kodeTerlihat[$kodeKunci])) {
                $this->catat($nomor, $nama, 'error', "Kode {$kode} muncul lebih dari sekali di berkas.");

                return null;
            }
            $this->kodeTerlihat[$kodeKunci] = true;
            $pemilik = MataPelajaran::query()->whereRaw('lower(kode) = ?', [$kodeKunci])->first();
            if ($pemilik !== null && mb_strtolower($pemilik->nama) !== $kunci) {
                $this->catat($nomor, $nama, 'error', "Kode {$kode} sudah dipakai mata pelajaran \"{$pemilik->nama}\".");

                return null;
            }
        }

        $kodeAsc = NamaKolom::teks($baris['kode asc'] ?? null);
        if ($kodeAsc !== null && mb_strlen($kodeAsc) > 50) {
            $this->catat($nomor, $nama, 'error', 'Kode aSc terlalu panjang (maksimal 50 karakter).');

            return null;
        }

        $mapel = MataPelajaran::query()->whereRaw('lower(nama) = ?', [$kunci])->first() ?? new MataPelajaran;
        $baru = ! $mapel->exists;
        $mapel->fill(['kode' => $kode, 'nama' => $nama, 'kode_asc' => $kodeAsc]);
        $berubah = $baru || $mapel->isDirty();

        if ($tulis && $berubah) {
            $mapel->save();
        }

        return $baru ? 'baru' : ($berubah ? 'berubah' : 'tetap');
    }
}
