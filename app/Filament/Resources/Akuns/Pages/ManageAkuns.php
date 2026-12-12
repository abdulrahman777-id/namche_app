<?php

namespace App\Filament\Resources\Akuns\Pages;

use App\Actions\Akun\KelolaPeranJabatan;
use App\Filament\Resources\Akuns\AkunResource;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;

class ManageAkuns extends ManageRecords
{
    protected static string $resource = AkunResource::class;

    protected static ?string $breadcrumb = 'Data akun';

    protected ?string $heading = 'Akun guru dan staf';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('buat_staf')->label('Buat akun staf')
                ->visible(fn () => AkunResource::superAdmin())
                ->modalDescription('Untuk staf yang bukan guru (mis. tata usaha). Guru dibuat dari impor Dapodik atau menu Guru.')
                ->schema([
                    TextInput::make('nama')->label('Nama')->required()->maxLength(255),
                    TextInput::make('username')->label('Username')->required()->maxLength(50),
                    TextInput::make('email')->label('Email')->email()->required()->helperText('Dipakai untuk masuk panel admin.'),
                    CheckboxList::make('peran')->label('Peran jabatan')->options(KelolaPeranJabatan::opsi())->default(['admin_tu']),
                ])
                ->action(function (array $data) {
                    app(KelolaPeranJabatan::class)->buatStaf(auth()->user(), $data['nama'], $data['username'], $data['email'], $data['peran'] ?? []);
                    Notification::make()->success()->title('Akun dibuat. Cetak password awal di Akun → Password awal (kelompok Staf).')->send();
                }),
        ];
    }
}
