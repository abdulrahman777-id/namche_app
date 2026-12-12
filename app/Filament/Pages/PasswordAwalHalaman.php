<?php

namespace App\Filament\Pages;

use App\Enums\Izin;
use App\Filament\Clusters\Akun\AkunCluster;
use App\Models\PasswordAwal;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

/**
 * Tab "Password awal": daftar kelompok yang password awalnya menunggu dicetak.
 * Setiap daftar hanya dapat dibuka SATU kali (lihat CetakPasswordAwalController); halaman ini tidak pernah menampilkan password.
 */
class PasswordAwalHalaman extends Page
{
    protected string $view = 'filament.pages.password-awal';

    protected static ?string $cluster = AkunCluster::class;

    protected static ?string $slug = 'password-awal';

    protected static ?string $title = 'Password awal';

    protected static ?string $navigationLabel = 'Password awal';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPrinter;

    public static function canAccess(): bool
    {
        return auth()->user()?->can(Izin::KelolaAkun->value) ?? false;
    }

    /** @return Collection<int, \stdClass> baris dengan properti kelompok dan jumlah */
    public function kelompok(): Collection
    {
        return PasswordAwal::query()
            ->toBase()
            ->selectRaw('kelompok, count(*) as jumlah')
            ->groupBy('kelompok')
            ->orderBy('kelompok')
            ->get();
    }
}
