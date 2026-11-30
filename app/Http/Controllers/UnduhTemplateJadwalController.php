<?php

namespace App\Http\Controllers;

use Symfony\Component\HttpFoundation\StreamedResponse;

/** Template CSV jadwal pelajaran: hanya baris header, tanpa data contoh yang bisa terimpor tanpa sengaja. */
class UnduhTemplateJadwalController
{
    public function __invoke(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            fputcsv($out, ['kelas', 'hari', 'jam_ke', 'mata_pelajaran', 'guru'], ',', '"', '');
            fclose($out);
        }, 'template-jadwal.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
