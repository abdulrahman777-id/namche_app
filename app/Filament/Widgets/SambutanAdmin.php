<?php

namespace App\Filament\Widgets;

use App\Enums\StatusIzin;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\PengajuanIzin;
use App\Models\PengajuanIzinJam;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use Filament\Widgets\Widget;

/** Pita sambutan dasbor admin: salam, tanggal, dan empat angka ringkas sekolah. */
class SambutanAdmin extends Widget
{
    protected string $view = 'filament.widgets.sambutan-admin';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = -10;

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $tahunAktif = TahunAjaran::aktif();

        return [
            'nama' => auth()->user()?->name,
            'tahunAjaran' => $tahunAktif?->nama,
            'angka' => [
                ['label' => 'Siswa aktif', 'nilai' => Siswa::query()->where('aktif', true)->count(), 'warna' => 'daun', 'ikon' => 'heroicon-o-user-group'],
                ['label' => 'Guru', 'nilai' => Guru::query()->count(), 'warna' => 'toska', 'ikon' => 'heroicon-o-academic-cap'],
                ['label' => 'Kelas tahun ini', 'nilai' => $tahunAktif ? Kelas::query()->where('tahun_ajaran_id', $tahunAktif->id)->count() : 0, 'warna' => 'saga', 'ikon' => 'heroicon-o-building-library'],
                [
                    'label' => 'Izin menunggu',
                    'nilai' => PengajuanIzin::query()->where('status', StatusIzin::Diajukan->value)->count()
                        + PengajuanIzinJam::query()->where('status', 'menunggu')->count(),
                    'warna' => 'kunyit',
                    'ikon' => 'heroicon-o-document-text',
                ],
            ],
        ];
    }
}
