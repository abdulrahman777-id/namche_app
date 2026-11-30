<?php

namespace App\Filament\Resources\Siswas\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SiswaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identitas')
                    ->columns(2)
                    ->schema([
                        TextInput::make('nama')->label('Nama')->required()->maxLength(255),
                        TextInput::make('nisn')->label('NISN')->required()
                            ->length(10)->regex('/^\d{10}$/')
                            ->validationMessages(['regex' => 'NISN harus 10 digit angka.'])
                            ->unique(ignoreRecord: true)
                            ->helperText('10 digit; disimpan sebagai teks. Username login siswa.'),
                        TextInput::make('nis')->label('NIS (NIPD)')->maxLength(30)
                            ->helperText('Username login orang tua. Kosong = akun orang tua belum dibuat.'),
                        TextInput::make('nik')->label('NIK')->maxLength(20),
                        Select::make('jk')->label('Jenis kelamin')->options(['L' => 'Laki-laki', 'P' => 'Perempuan']),
                        TextInput::make('agama')->label('Agama')->maxLength(30),
                        TextInput::make('tempat_lahir')->label('Tempat lahir')->maxLength(255),
                        DatePicker::make('tanggal_lahir')->label('Tanggal lahir')->displayFormat('d-m-Y'),
                    ]),
                Section::make('Kontak dan asal')
                    ->columns(2)
                    ->schema([
                        TextInput::make('hp')->label('HP siswa')->tel()->maxLength(30)
                            ->helperText('Bukan nomor orang tua. Nomor WhatsApp orang tua dikelola di tab Orang tua.'),
                        TextInput::make('sekolah_asal')->label('Sekolah asal')->maxLength(255),
                        Textarea::make('alamat')->label('Alamat')->columnSpanFull(),
                        Toggle::make('aktif')->label('Aktif')->default(true),
                    ]),
            ]);
    }
}
