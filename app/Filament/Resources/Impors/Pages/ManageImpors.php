<?php

namespace App\Filament\Resources\Impors\Pages;

use App\Actions\Impor\BuatPratinjauImpor;
use App\Enums\JenisImpor;
use App\Filament\Resources\Impors\ImporResource;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

class ManageImpors extends ManageRecords
{
    protected static string $resource = ImporResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('impor_baru')
                ->label('Impor baru')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->modalDescription('Unggah file ekspor Dapodik (.xlsx) atau template guru. Anda akan melihat pratinjau sebelum data diubah.')
                ->schema([
                    Select::make('jenis')->label('Jenis data')->required()
                        ->options(collect(JenisImpor::cases())->mapWithKeys(fn (JenisImpor $j) => [$j->value => $j->label()])->all()),
                    FileUpload::make('berkas')->label('File Excel (.xlsx)')->required()
                        ->disk('local')->directory('impor')->visibility('private')
                        ->acceptedFileTypes(['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'])
                        ->maxSize(20480)
                        ->storeFileNamesIn('nama_file'),
                ])
                ->action(function (array $data) {
                    $impor = app(BuatPratinjauImpor::class)->jalankan(
                        (string) $data['berkas'],
                        (string) ($data['nama_file'] ?? basename((string) $data['berkas'])),
                        JenisImpor::from($data['jenis']),
                        auth()->user(),
                    );

                    if ($impor->status === 'gagal') {
                        Notification::make()->title('Pratinjau gagal')->body((string) $impor->pesan_gagal)->danger()->send();

                        return;
                    }

                    Notification::make()->title('Pratinjau siap. Buka "Ringkasan", lalu "Terapkan".')->success()->send();
                }),
        ];
    }
}
