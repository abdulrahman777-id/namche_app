<?php

namespace App\Filament\Pemantauan\Pages;

use App\Actions\Audit\CatatAudit;
use App\Models\User;
use App\Services\Modul\AksesModul;
use App\Services\Modul\RegistriModul;
use App\Services\Supervisi\LingkupSupervisi;
use App\Services\Supervisi\RekapGuruMengajar;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Rekap bulanan per guru: sesi terjadwal, mengajar, digantikan, dan jam kosong. Hanya cakupan penuh. */
class RekapGuruHalaman extends Page
{
    protected string $view = 'filament.pemantauan.rekap-guru';

    protected static ?string $title = 'Rekap mengajar per guru';

    protected static ?string $navigationLabel = 'Rekap per guru';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'rekap-guru';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTableCells;

    /** Bulan terpilih, format Y-m. */
    public string $bulan = '';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && app(AksesModul::class)->punya($user, RegistriModul::PRESENSI_JURNAL)
            && app(LingkupSupervisi::class)->untuk($user) === LingkupSupervisi::PENUH;
    }

    public function mount(): void
    {
        $this->bulan = now()->format('Y-m');
    }

    /** @return array<string, string> Y-m => label, dua belas bulan terakhir */
    public function opsiBulan(): array
    {
        $opsi = [];
        for ($i = 0; $i < 12; $i++) {
            $b = now()->startOfMonth()->subMonths($i);
            $opsi[$b->format('Y-m')] = $b->locale('id')->translatedFormat('F Y');
        }

        return $opsi;
    }

    private function bulanTerpilih(): Carbon
    {
        // Nilai dari klien: hanya bulan dalam daftar yang diterima.
        return array_key_exists($this->bulan, $this->opsiBulan()) ? Carbon::createFromFormat('Y-m-d', $this->bulan.'-01')->startOfDay() : now()->startOfMonth();
    }

    /** @return Collection<int, array{guru_id: int, nama: string, terjadwal: int, tepat_waktu: int, terlambat: int, pengganti: int, izin: int, jam_kosong: int, persen: int}> */
    public function rekap(): Collection
    {
        return app(RekapGuruMengajar::class)->bulan($this->bulanTerpilih());
    }

    public function unduh(RekapGuruMengajar $layanan, CatatAudit $audit): StreamedResponse
    {
        abort_unless(self::canAccess(), 403);

        $bulan = $this->bulanTerpilih();
        $rekap = $layanan->bulan($bulan);
        $path = tempnam(sys_get_temp_dir(), 'rekap').'.xlsx';

        $writer = new Writer;
        $writer->openToFile($path);
        $writer->getCurrentSheet()->setName('Rekap per guru');
        $writer->addRow(Row::fromValues(['Rekap mengajar '.$bulan->locale('id')->translatedFormat('F Y')]));
        $writer->addRow(Row::fromValues(['Mengajar = presensi dan kemajuan kelas tersimpan. Jam kosong = sesi sudah lewat tanpa itu dan tanpa izin disetujui. Persen = mengajar / (terjadwal - izin).']));
        $writer->addRow(Row::fromValues(['Guru', 'Terjadwal', 'Tepat waktu', 'Terlambat', 'Digantikan', 'Izin disetujui', 'Jam kosong', 'Persen mengajar']));
        foreach ($rekap as $r) {
            // Nama diawali karakter rumus dinetralkan agar tidak dijalankan Excel.
            $nama = preg_match('/^[=+\-@\t\r]/', $r['nama']) === 1 ? "'".$r['nama'] : $r['nama'];
            $writer->addRow(Row::fromValues([$nama, $r['terjadwal'], $r['tepat_waktu'], $r['terlambat'], $r['pengganti'], $r['izin'], $r['jam_kosong'], $r['persen']]));
        }
        $writer->close();
        $audit->jalankan('rekap-guru.ekspor', null, null, ['format' => 'xlsx', 'bulan' => $bulan->format('Y-m')]);

        return response()->streamDownload(function () use ($path) {
            readfile($path);
            @unlink($path);
        }, 'rekap-mengajar-'.$bulan->format('Y-m').'.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
