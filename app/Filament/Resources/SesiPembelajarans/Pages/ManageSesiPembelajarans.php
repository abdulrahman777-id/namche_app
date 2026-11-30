<?php

namespace App\Filament\Resources\SesiPembelajarans\Pages;

use App\Actions\Sesi\BentukSesiHarian;
use App\Filament\Resources\SesiPembelajarans\SesiPembelajaranResource;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

class ManageSesiPembelajarans extends ManageRecords
{
    protected static string $resource = SesiPembelajaranResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('bentuk_sesi')
                ->label('Bentuk sesi dari jadwal')
                ->icon(Heroicon::OutlinedPlusCircle)
                ->modalDescription('Sesi dibentuk otomatis setiap pukul 05.00. Gunakan ini untuk tanggal lain atau bila scheduler terlambat. Aman dijalankan berulang.')
                ->schema([
                    DatePicker::make('tanggal')->label('Tanggal')->required()->default(now())->displayFormat('d-m-Y'),
                ])
                ->action(function (array $data) {
                    $dibuat = app(BentukSesiHarian::class)->jalankan($data['tanggal']);
                    Notification::make()->title($dibuat.' sesi baru dibentuk.')->success()->send();
                }),
        ];
    }
}
