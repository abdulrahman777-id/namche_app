<?php

namespace App\Filament\Resources\Impors\Pages;

use App\Actions\Impor\BuatPratinjauImpor;
use App\Enums\JenisImpor;
use App\Filament\Resources\Impors\ImporResource;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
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
            ActionGroup::make([
                Action::make('template_guru')->label('Template guru (GTT)')->icon(Heroicon::OutlinedArrowDownTray)
                    ->url(route('template-guru.unduh')),
                Action::make('template_karyawan')->label('Template karyawan')->icon(Heroicon::OutlinedArrowDownTray)
                    ->url(route('template-karyawan.unduh')),
                Action::make('template_ruang')->label('Template ruang')->icon(Heroicon::OutlinedArrowDownTray)
                    ->url(route('template-ruang.unduh')),
                Action::make('template_penugasan')->label('Template penugasan guru')->icon(Heroicon::OutlinedArrowDownTray)
                    ->url(route('template-penugasan.unduh')),
                Action::make('template_mapel')->label('Template mata pelajaran')->icon(Heroicon::OutlinedArrowDownTray)
                    ->url(route('template-mapel.unduh')),
                Action::make('template_jam')->label('Template jam pelajaran')->icon(Heroicon::OutlinedArrowDownTray)
                    ->url(route('template-jam.unduh')),
                Action::make('template_kaldik')->label('Template kalender pendidikan')->icon(Heroicon::OutlinedArrowDownTray)
                    ->url(route('template-kaldik.unduh')),
                Action::make('template_jadwal')->label('Template jadwal (CSV)')->icon(Heroicon::OutlinedArrowDownTray)
                    ->url(route('template-jadwal.unduh')),
            ])
                ->label('Unduh template')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->button(),
            Action::make('impor_baru')
                ->label('Impor baru')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->modalDescription('Unggah ekspor Dapodik (.xlsx), template guru, karyawan, ruang, mata pelajaran, jam pelajaran, kalender pendidikan, atau penugasan guru (.xlsx), jadwal pelajaran (.csv), atau ekspor aSc Timetables (.xml). Anda akan melihat pratinjau sebelum data diubah.')
                ->schema([
                    Select::make('jenis')->label('Jenis data')->required()
                        ->options(collect(JenisImpor::cases())->mapWithKeys(fn (JenisImpor $j) => [$j->value => $j->label()])->all()),
                    FileUpload::make('berkas')->label('Berkas (.xlsx untuk Dapodik/template, .csv untuk jadwal, .xml untuk aSc Timetables)')->required()
                        ->disk('local')->directory('impor')->visibility('private')
                        ->acceptedFileTypes([
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip',
                            'text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel', 'text/xml', 'application/xml',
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
