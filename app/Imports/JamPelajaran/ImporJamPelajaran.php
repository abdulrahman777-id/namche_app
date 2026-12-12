<?php

namespace App\Imports\JamPelajaran;

use App\Enums\JenisImpor;
use App\Imports\Dapodik\NamaKolom;
use App\Imports\ImporXlsxSederhana;
use App\Models\JamPelajaran;

/**
 * Impor jam pelajaran dari template Excel. Upsert berdasarkan nomor "Jam ke-"; mengimpor ulang berkas yang sama
 * tidak mengubah data. Tumpang tindih diperiksa terhadap keadaan akhir (jam di basis data yang nomornya tidak ada
 * di berkas + jam di berkas), sehingga menggeser seluruh jam sekaligus tidak ditolak oleh jam lama.
 */
class ImporJamPelajaran extends ImporXlsxSederhana
{
    /** @var array<int, string> nomor jam => pesan tumpang tindih */
    private array $bentrok = [];

    /** @var array<int, true> */
    private array $urutanTerlihat = [];

    protected function jenis(): JenisImpor
    {
        return JenisImpor::JamPelajaran;
    }

    protected function kunciNama(): string
    {
        return 'jam ke';
    }

    protected function mulai(): void
    {
        $this->bentrok = [];
        $this->urutanTerlihat = [];
    }

    /** Hitung tumpang tindih sekali untuk seluruh berkas. */
    protected function prabaca(string $path): void
    {
        $dariBerkas = [];
        foreach ($this->pembaca->baris($path, $this->jenis()) as $baris) {
            $data = $this->urai($baris);
            if (is_array($data) && ! isset($dariBerkas[$data['urutan']])) {
                $dariBerkas[$data['urutan']] = ['mulai' => $data['mulai'], 'selesai' => $data['selesai'], 'berkas' => true];
            }
        }

        $akhir = $dariBerkas;
        foreach (JamPelajaran::query()->get() as $jam) {
            if (! isset($akhir[(int) $jam->urutan])) {
                $akhir[(int) $jam->urutan] = ['mulai' => $jam->mulai(), 'selesai' => $jam->selesai(), 'berkas' => false];
            }
        }

        foreach ($akhir as $a => $x) {
            foreach ($akhir as $b => $y) {
                if ($a !== $b && $x['berkas'] && $x['mulai'] < $y['selesai'] && $x['selesai'] > $y['mulai'] && ! isset($this->bentrok[$a])) {
                    $this->bentrok[$a] = "Tumpang tindih dengan jam ke-{$b} ({$y['mulai']}–{$y['selesai']}).";
                }
            }
        }
    }

    protected function prosesBaris(array $baris, int $nomor, bool $tulis): ?string
    {
        $nama = NamaKolom::teks($baris['jam ke'] ?? null);
        $data = $this->urai($baris);
        if (is_string($data)) {
            $this->catat($nomor, $nama, 'error', $data);

            return null;
        }

        if (isset($this->urutanTerlihat[$data['urutan']])) {
            $this->catat($nomor, $nama, 'error', "Jam ke-{$data['urutan']} muncul lebih dari sekali di berkas.");

            return null;
        }
        $this->urutanTerlihat[$data['urutan']] = true;

        if (isset($this->bentrok[$data['urutan']])) {
            $this->catat($nomor, $nama, 'error', $this->bentrok[$data['urutan']]);

            return null;
        }

        $jam = JamPelajaran::query()->where('urutan', $data['urutan'])->first() ?? new JamPelajaran;
        $baru = ! $jam->exists;
        $jam->fill(['urutan' => $data['urutan'], 'jenis' => $data['jenis'], 'jam_mulai' => $data['mulai'], 'jam_selesai' => $data['selesai'], 'label' => $data['label']]);
        $berubah = $baru || $jam->isDirty();

        if ($tulis && $berubah) {
            $jam->save();
        }

        return $baru ? 'baru' : ($berubah ? 'berubah' : 'tetap');
    }

    /**
     * @param  array<string, mixed>  $baris
     * @return array{urutan: int, jenis: string, mulai: string, selesai: string, label: ?string}|string pesan galat bila tidak valid
     */
    private function urai(array $baris): array|string
    {
        $teksUrutan = NamaKolom::teks($baris['jam ke'] ?? null);
        if ($teksUrutan === null || preg_match('/^\d{1,2}$/', $teksUrutan) !== 1 || (int) $teksUrutan < 1 || (int) $teksUrutan > 20) {
            return $teksUrutan === null ? 'Jam ke- kosong.' : "Jam ke- \"{$teksUrutan}\" harus angka bulat 1-20.";
        }

        $jenis = JamPelajaran::PELAJARAN;
        $teksJenis = NamaKolom::teks($baris['jenis'] ?? null);
        if ($teksJenis !== null) {
            $jenis = match (mb_strtolower($teksJenis)) {
                'pelajaran' => JamPelajaran::PELAJARAN,
                'istirahat' => JamPelajaran::ISTIRAHAT,
                default => null,
            };
            if ($jenis === null) {
                return "Jenis \"{$teksJenis}\" tidak dikenal. Pilihan: Pelajaran, Istirahat.";
            }
        }

        $mulai = NamaKolom::waktu($baris['jam mulai'] ?? null);
        $selesai = NamaKolom::waktu($baris['jam selesai'] ?? null);
        if ($mulai === null || $selesai === null) {
            return 'Jam mulai dan jam selesai wajib diisi dengan format HH:MM (mis. 07:00).';
        }
        if ($selesai <= $mulai) {
            return 'Jam selesai harus setelah jam mulai.';
        }

        $label = NamaKolom::teks($baris['keterangan'] ?? null);
        if ($label !== null && mb_strlen($label) > 255) {
            return 'Keterangan terlalu panjang (maksimal 255 karakter).';
        }

        return ['urutan' => (int) $teksUrutan, 'jenis' => $jenis, 'mulai' => $mulai, 'selesai' => $selesai, 'label' => $label];
    }
}
