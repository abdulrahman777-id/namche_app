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
use Illuminate\Support\Facades\Storage;

class ManageImpors extends ManageRecords
{
    protected static string $resource = ImporResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('template_jadwal')
                ->label('Unduh template CSV jadwal')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->url(route('template-jadwal.unduh')),
            Action::make('template_guru')
                ->label('Unduh template guru (GTT)')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->url(route('template-guru.unduh')),
            Action::make('template_karyawan')
                ->label('Unduh template karyawan')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->url(route('template-karyawan.unduh')),
            Action::make('template_ruang')
                ->label('Unduh template ruang')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->url(route('template-ruang.unduh')),
            Action::make('impor_baru')
                ->label('Impor baru')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->modalDescription('Unggah ekspor Dapodik (.xlsx), template guru, karyawan, atau ruang (.xlsx), atau jadwal pelajaran (.csv). Anda akan melihat pratinjau sebelum data diubah.')
                ->schema([
                    Select::make('jenis')->label('Jenis data')->required()
                        ->options(collect(JenisImpor::cases())->mapWithKeys(fn (JenisImpor $j) => [$j->value => $j->label()])->all()),
                    FileUpload::make('berkas')->label('Berkas (.xlsx untuk Dapodik/template, .csv untuk jadwal)')->required()
                        ->disk('local')->directory('impor')->visibility('private')
                        ->acceptedFileTypes([
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip',
                            'text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel',
                        ])
                        ->maxSize(20480)
                        ->storeFileNamesIn('nama_file'),
                ])
                ->action(function (array $data) {
                    $jenis = JenisImpor::from($data['jenis']);
                    $nama = (string) ($data['nama_file'] ?? basename((string) $data['berkas']));
                    if (! in_array(strtolower(pathinfo($nama, PATHINFO_EXTENSION)), $jenis->ekstensi(), true)) {
                        Storage::disk('local')->delete((string) $data['berkas']);
                        Notification::make()->title('Jenis berkas tidak sesuai')
                            ->body('Untuk "'.$jenis->label().'" unggah berkas .'.implode(' atau .', $jenis->ekstensi()).'.')
                            ->danger()->send();

                        return;
                    }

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
