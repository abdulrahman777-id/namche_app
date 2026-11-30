<?php

namespace App\Actions\Impor;

use App\Enums\JenisImpor;
use App\Imports\PemrosesImporFactory;
use App\Models\Impor;
use App\Models\User;
use Throwable;

class BuatPratinjauImpor
{
    public function __construct(private PemrosesImporFactory $pemroses) {}

    /**
     * @param  string  $path  path relatif pada disk "local" (privat), di luar webroot
     */
    public function jalankan(string $path, string $namaFile, JenisImpor $jenis, ?User $pengguna = null): Impor
    {
        $impor = Impor::query()->create([
            'user_id' => $pengguna?->id,
            'jenis' => $jenis->value,
            'nama_file' => $namaFile,
            'path' => $path,
            'status' => 'pratinjau',
        ]);

        try {
            $hasil = $this->pemroses->untuk($jenis)->jalankan($impor, terapkan: false);
            $impor->update(['ringkasan' => $hasil['ringkasan'], 'masalah' => $hasil['masalah']]);
        } catch (Throwable $e) {
            $impor->update(['status' => 'gagal', 'pesan_gagal' => $e->getMessage()]);
        }

        return $impor->refresh();
    }
}
