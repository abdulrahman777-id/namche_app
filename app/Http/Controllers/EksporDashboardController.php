<?php

namespace App\Http\Controllers;

use App\Actions\Audit\CatatAudit;
use App\Models\User;
use App\Services\Dashboard\DasborKehadiran;
use Illuminate\Http\Request;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Ekspor rekap dashboard kehadiran ke Excel (FR-18), dengan filter dan cakupan yang sama seperti halaman. */
class EksporDashboardController
{
    public function __invoke(Request $request, DasborKehadiran $dasbor, CatatAudit $audit): BinaryFileResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $dasbor->ambil($user, $request->only(['periode', 'dari', 'sampai', 'tahun_ajaran_id', 'kelas_id']));
        abort_if($data === null, 403);

        $path = tempnam(sys_get_temp_dir(), 'dash').'.xlsx';
        $writer = new Writer;
        $writer->openToFile($path);

        $kepala = ['Hadir', 'Terlambat', 'Sakit', 'Izin', 'Izin tidak ikut', 'Alpa', 'Total jam', 'Persen hadir'];
        $angka = fn (array $b) => [$b['hadir'], $b['terlambat'], $b['sakit'], $b['izin'], $b['izin_tidak_ikut'], $b['alpa'], $b['total'], $b['persen'] ?? ''];

        $sheet = $writer->getCurrentSheet();
        $sheet->setName('Per kelas');
        $writer->addRow(Row::fromValues(['Rekap kehadiran '.$data['dari']->format('d-m-Y').' s.d. '.$data['sampai']->format('d-m-Y')]));
        $writer->addRow(Row::fromValues(['Persen hadir = (hadir + terlambat) / seluruh baris presensi (per siswa per jam pelajaran).']));
        $writer->addRow(Row::fromValues(['Kelas', 'Angkatan', ...$kepala]));
        foreach ($data['perKelas'] as $k) {
            $writer->addRow(Row::fromValues([$k['kelas'], $k['tingkat'], ...$angka($k)]));
        }

        $writer->addNewSheetAndMakeItCurrent()->setName('Per angkatan');
        $writer->addRow(Row::fromValues(['Angkatan', ...$kepala]));
        foreach ($data['perAngkatan'] as $a) {
            $writer->addRow(Row::fromValues([$a['tingkat'], ...$angka($a)]));
        }

        $writer->addNewSheetAndMakeItCurrent()->setName('Tren');
        $writer->addRow(Row::fromValues(['Periode', 'Total jam', 'Persen hadir']));
        foreach ($data['tren'] as $t) {
            $writer->addRow(Row::fromValues([$t['label'], $t['total'], $t['persen'] ?? '']));
        }

        $writer->addNewSheetAndMakeItCurrent()->setName('Alpa berulang');
        $writer->addRow(Row::fromValues(["Alpa pada >= {$data['ambang']} hari dalam {$data['jendela']} hari terakhir"]));
        $writer->addRow(Row::fromValues(['Nama', 'Kelas', 'Hari alpa', 'Jam alpa']));
        foreach ($data['alpaBerulang'] as $s) {
            $writer->addRow(Row::fromValues([$s['nama'], $s['kelas'], $s['hari'], $s['jam']]));
        }

        $writer->close();
        $audit->jalankan('dashboard.ekspor', null, null, ['format' => 'xlsx', 'dari' => $data['dari']->toDateString(), 'sampai' => $data['sampai']->toDateString()]);

        return response()->download($path, 'rekap-kehadiran-'.$data['dari']->format('Ymd').'-'.$data['sampai']->format('Ymd').'.xlsx')->deleteFileAfterSend(true);
    }
}
