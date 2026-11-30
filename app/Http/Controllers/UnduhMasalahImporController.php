<?php

namespace App\Http\Controllers;

use App\Models\Impor;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UnduhMasalahImporController
{
    public function __invoke(Impor $impor): StreamedResponse
    {
        /** @var list<array{baris: int, nama: ?string, tingkat: string, pesan: string}> $masalah */
        $masalah = $impor->masalah ?? [];

        return response()->streamDownload(function () use ($masalah) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['baris', 'nama', 'tingkat', 'pesan']);
            foreach ($masalah as $m) {
                fputcsv($out, [$m['baris'], $m['nama'], $m['tingkat'], $m['pesan']]);
            }
            fclose($out);
        }, 'laporan-masalah-impor-'.$impor->id.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
