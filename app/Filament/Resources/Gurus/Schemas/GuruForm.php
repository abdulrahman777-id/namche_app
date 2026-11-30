<?php

namespace App\Filament\Resources\Gurus\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class GuruForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identitas')
                    ->columns(2)
                    ->schema([
                        TextInput::make('nama')->label('Nama')->required()->maxLength(255),
                        TextInput::make('nik')->label('NIK')->required()->maxLength(20)
                            ->unique(ignoreRecord: true)
                            ->helperText('Wajib dan unik. Tulis sebagai teks.'),
                        TextInput::make('nip')->label('NIP')->maxLength(30)->helperText('Boleh kosong (guru honor).'),
                        TextInput::make('nuptk')->label('NUPTK')->maxLength(30)->helperText('Boleh kosong.'),
                        Select::make('jk')->label('Jenis kelamin')->options(['L' => 'Laki-laki', 'P' => 'Perempuan']),
                        TextInput::make('tempat_lahir')->label('Tempat lahir')->maxLength(255),
                        DatePicker::make('tanggal_lahir')->label('Tanggal lahir')->displayFormat('d-m-Y'),
                    ]),
                Section::make('Kepegawaian')
                    ->columns(2)
                    ->schema([
                        TextInput::make('status_kepegawaian')->label('Status kepegawaian')
                            ->datalist(['PNS', 'PPPK', 'Guru Honor Sekolah', 'Tenaga Honor Sekolah']),
                        TextInput::make('jenis_ptk')->label('Jenis PTK')->maxLength(255),
                        TextInput::make('tugas_tambahan')->label('Tugas tambahan')->maxLength(255)
                            ->helperText('Dasar usulan role (wali kelas, waka, dll.); role tetap dikonfirmasi admin.'),
                        TextInput::make('kode_asc')->label('Kode aSc')->maxLength(50)
                            ->helperText('Disiapkan untuk impor aSc Timetables kelak.'),
                    ]),
                Section::make('Kontak')
                    ->columns(2)
                    ->schema([
                        TextInput::make('hp')->label('HP')->tel()->maxLength(30),
                        TextInput::make('email')->label('Email')->email()->maxLength(255),
                        Textarea::make('alamat')->label('Alamat')->columnSpanFull(),
                    ]),
            ]);
    }
}
