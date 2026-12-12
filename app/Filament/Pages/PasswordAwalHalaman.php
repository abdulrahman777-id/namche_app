<?php

namespace App\Filament\Pages;

use App\Actions\Akun\BuatUlangPasswordAwal;
use App\Enums\Izin;
use App\Filament\Clusters\Akun\AkunCluster;
use App\Jobs\BuatUlangPasswordAwalJob;
use App\Models\PasswordAwal;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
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

    /** @return array<string, int> akun yang belum pernah masuk dan belum menunggu cetak, per jenis akun */
    public function belumMasuk(): array
    {
        return app(BuatUlangPasswordAwal::class)->ringkasanPerJenis();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('buat_ulang')
                ->label('Buat ulang password awal')
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('warning')
                ->modalHeading('Buat ulang password awal')
                ->modalDescription('Hanya untuk akun yang belum pernah masuk. Password lamanya tidak berlaku lagi; yang baru muncul di daftar cetak (dapat dibuka satu kali).')
                ->modalSubmitActionLabel('Buat ulang')
                ->schema([
                    Select::make('kelompok')->label('Kelompok')->required()->searchable()
                        ->options(fn () => ['__semua' => 'Semua kelompok'] + collect(app(BuatUlangPasswordAwal::class)->ringkasan())->mapWithKeys(fn (int $n, string $k) => [$k => "{$k} ({$n} akun)"])->all()),
                ])
                ->visible(fn () => $this->belumMasuk() !== [])
                ->action(function (array $data) {
                    $kelompok = $data['kelompok'] === '__semua' ? null : (string) $data['kelompok'];
                    BuatUlangPasswordAwalJob::dispatch($kelompok, auth()->id());
                    Notification::make()->success()->title('Password awal sedang dibuat ulang. Daftar cetak muncul di bawah beberapa saat lagi.')->send();
                }),
        ];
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
