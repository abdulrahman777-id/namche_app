<?php

namespace App\Filament\Pages;

use App\Enums\Izin;
use App\Services\Modul\AksesModul;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/** Saklar modul aplikasi (hanya Super Admin). Modul yang dimatikan hilang dari menu dan ditolak di alamatnya. */
class ModulHalaman extends Page
{
    protected string $view = 'filament.pages.modul';

    protected static ?string $title = 'Modul aplikasi';

    protected static ?string $navigationLabel = 'Modul';

    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?int $navigationSort = 4;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?string $slug = 'modul';

    public static function canAccess(): bool
    {
        return auth()->user()?->can(Izin::KelolaModul->value) ?? false;
    }

    /** @return list<array{kunci: string, nama: string, deskripsi: string, aktif: bool, ditugaskan: int, bisaDitugaskan: bool}> */
    public function modul(): array
    {
        $akses = app(AksesModul::class);

        return array_values(array_map(fn ($d) => [
            'kunci' => $d->kunci,
            'nama' => $d->nama,
            'deskripsi' => $d->deskripsi,
            'aktif' => $akses->aktif($d->kunci),
            'ditugaskan' => $akses->jumlahDitugaskan($d->kunci),
            'bisaDitugaskan' => $d->bisaDitugaskan,
        ], $akses->daftar()));
    }

    public function ubah(string $kunci): void
    {
        abort_unless(self::canAccess(), 403);
        $akses = app(AksesModul::class);
        $definisi = $akses->definisi($kunci);
        abort_if($definisi === null, 404);

        $baru = ! $akses->aktif($kunci);
        $akses->setAktif($kunci, $baru);

        Notification::make()->success()->title('Modul '.$definisi->nama.($baru ? ' dinyalakan' : ' dimatikan'))->send();
    }
}
