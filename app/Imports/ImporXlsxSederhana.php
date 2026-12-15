<?php

namespace App\Imports;

use App\Enums\JenisImpor;
use App\Imports\Dapodik\NamaKolom;
use App\Imports\Dapodik\PembacaDapodik;
use App\Models\Impor;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Kerangka impor Excel satu-tabel (karyawan, ruang): baca per baris, hitung baru/berubah/tetap/bermasalah,
 * dan kumpulkan laporan masalah. Subkelas hanya menyatakan cara memproses satu baris.
 */
abstract class ImporXlsxSederhana implements ProsesImpor
{
    public const MAKS_MASALAH = 1000;

    /** @var array<string, mixed> */
    protected array $ringkasan = [];

    /** @var list<array{baris: int, nama: ?string, tingkat: string, pesan: string}> */
    protected array $masalah = [];

    public function __construct(protected PembacaDapodik $pembaca) {}

    abstract protected function jenis(): JenisImpor;

    /** Siapkan keadaan awal (cache, penanda duplikat) sebelum membaca berkas. */
    protected function mulai(): void {}

    /** Dipanggil sekali setelah semua baris diproses (mis. merapikan data terkait). */
    protected function selesai(bool $tulis): void {}

    /** Dipanggil sekali sebelum baris diproses, bila pemeriksaan butuh melihat seluruh berkas (mis. tumpang tindih). */
    protected function prabaca(string $path): void {}

    /**
     * @param  array<string, mixed>  $baris  kunci = judul kolom ternormalisasi
     * @return 'baru'|'berubah'|'tetap'|null null = baris bermasalah (sudah dicatat) dan dilewati
     */
    abstract protected function prosesBaris(array $baris, int $nomor, bool $tulis): ?string;

    /** Kunci nama untuk laporan galat. */
    abstract protected function kunciNama(): string;

    /**
     * @return array{ringkasan: array<string, mixed>, masalah: list<array<string, mixed>>}
     */
    public function jalankan(Impor $impor, bool $terapkan): array
    {
        $path = Storage::disk('local')->path((string) $impor->path);

        $this->ringkasan = ['total' => 0, 'baru' => 0, 'berubah' => 0, 'tetap' => 0, 'bermasalah' => 0, 'peringatan' => 0, 'akun_dibuat' => 0];
        $this->masalah = [];
        $this->mulai();
        $this->prabaca($path);

        foreach ($this->pembaca->baris($path, $this->jenis()) as $nomor => $baris) {
            $this->ringkasan['total']++;

            try {
                $status = $this->prosesBaris($baris, $nomor, $terapkan);
            } catch (Throwable $e) {
                $status = null;
                $this->catat($nomor, NamaKolom::teks($baris[$this->kunciNama()] ?? null), 'error', 'Gagal diproses: '.$e->getMessage());
            }

            if ($status === null) {
                $this->ringkasan['bermasalah']++;
            } else {
                $this->ringkasan[$status]++;
            }
        }

        $this->selesai($terapkan);
        $this->ringkasan['peringatan'] = count(array_filter($this->masalah, fn ($m) => $m['tingkat'] === 'peringatan'));

        return ['ringkasan' => $this->ringkasan, 'masalah' => $this->masalah];
    }

    protected function catat(int $nomor, ?string $nama, string $tingkat, string $pesan): void
    {
        if (count($this->masalah) < self::MAKS_MASALAH) {
            $this->masalah[] = ['baris' => $nomor, 'nama' => $nama, 'tingkat' => $tingkat, 'pesan' => $pesan];
        }
    }
}
