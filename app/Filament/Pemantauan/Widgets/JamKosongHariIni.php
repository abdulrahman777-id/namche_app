<?php

namespace App\Filament\Pemantauan\Widgets;

use App\Filament\Pemantauan\Pages\SupervisiMengajar;
use App\Models\User;
use App\Services\Modul\AksesModul;
use App\Services\Modul\RegistriModul;
use App\Services\Supervisi\LingkupSupervisi;
use App\Services\Supervisi\SupervisiSesi;
use Filament\Widgets\Widget;

/** Sesi hari ini yang sudah lewat tetapi presensi dan kemajuan kelasnya belum tersimpan (jam kosong). */
class JamKosongHariIni extends Widget
{
    protected string $view = 'filament.pemantauan.widgets.jam-kosong-hari-ini';

    protected int|string|array $columnSpan = 1;

    protected static bool $isLazy = false;

    protected static ?int $sort = -9;

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && app(AksesModul::class)->punya($user, RegistriModul::PRESENSI_JURNAL)
            && app(LingkupSupervisi::class)->untuk($user) !== null;
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $hariIni = now()->startOfDay();
        $kueri = app(SupervisiSesi::class)->kueri($hariIni, $hariIni->copy(), null, null, 'belum_diisi');

        return [
            'jumlah' => (clone $kueri)->reorder()->count(),
            'daftar' => $kueri->with(['kelas', 'jadwal.guru', 'jadwal.mataPelajaran', 'jadwal.jamPelajaran'])->limit(6)->get(),
            'url' => SupervisiMengajar::getUrl(),
        ];
    }
}
