<?php

namespace App\Jobs;

use App\Imports\Dapodik\ImporDapodik;
use App\Models\Impor;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Throwable;

/** Impor berjalan di antrean dan membaca file per baris (streaming) agar hemat memori. */
class TerapkanImporDapodik implements ShouldQueue
{
    use Queueable;

    public int $timeout = 1800;

    public int $tries = 1;

    public function __construct(public int $imporId) {}

    public function handle(ImporDapodik $layanan): void
    {
        $impor = Impor::query()->find($this->imporId);
        if (! $impor || $impor->status !== 'antre') {
            return;
        }

        $impor->update(['status' => 'berjalan']);

        try {
            $hasil = $layanan->jalankan($impor, terapkan: true);

            if ($impor->path) {
                Storage::disk('local')->delete($impor->path);
            }

            $impor->update([
                'status' => 'selesai',
                'ringkasan' => $hasil['ringkasan'],
                'masalah' => $hasil['masalah'],
                'path' => null,
                'diterapkan_pada' => now(),
            ]);
        } catch (Throwable $e) {
            $impor->update(['status' => 'gagal', 'pesan_gagal' => $e->getMessage()]);
        }
    }
}
