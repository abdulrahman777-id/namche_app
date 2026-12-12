<?php

namespace App\Filament\Widgets;

use App\Enums\Izin;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\DB;

/** Jumlah siswa aktif dan kelas per tingkat (X, XI, XII) pada tahun ajaran aktif. */
class SiswaPerTingkat extends Widget
{
    protected string $view = 'filament.widgets.siswa-per-tingkat';

    protected int|string|array $columnSpan = 1;

    /** Dimuat bersama halaman (kueri ringan) agar tidak ada kotak kosong saat pertama dibuka. */
    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        return (bool) (auth()->user()?->can(Izin::LihatDataIndukSemua->value));
    }

    protected static ?int $sort = -6;

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $ta = TahunAjaran::aktif();
        $siswa = $ta ? DB::table('rombel as r')->join('kelas as k', 'k.id', '=', 'r.kelas_id')
            ->where('k.tahun_ajaran_id', $ta->id)->whereNull('r.tanggal_selesai')
            ->groupBy('k.tingkat')->selectRaw('k.tingkat, count(distinct r.siswa_id) as jumlah')->pluck('jumlah', 'tingkat') : collect();
        $kelas = $ta ? Kelas::query()->where('tahun_ajaran_id', $ta->id)->groupBy('tingkat')->selectRaw('tingkat, count(*) as jumlah')->pluck('jumlah', 'tingkat') : collect();

        $baris = [];
        foreach ([[10, 'X', 'toska'], [11, 'XI', 'daun'], [12, 'XII', 'kunyit']] as [$tingkat, $romawi, $warna]) {
            $baris[] = ['label' => 'Kelas '.$romawi, 'siswa' => (int) ($siswa[$tingkat] ?? 0), 'kelas' => (int) ($kelas[$tingkat] ?? 0), 'warna' => $warna];
        }
        $maks = max(1, ...array_column($baris, 'siswa'));

        return ['baris' => $baris, 'maks' => $maks, 'total' => array_sum(array_column($baris, 'siswa')), 'tahun' => $ta?->nama];
    }
}
