<?php

namespace App\Filament\Resources\Gurus\Schemas;

use App\Enums\Agama;
use App\Models\Guru;
use App\Services\Fonnte\NomorWa;
use App\Services\Fonnte\PengaturanFonnte;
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
                        TextInput::make('no_wa')->label('Nomor WhatsApp')->tel()->maxLength(20)
                            ->helperText('Dipakai untuk pemberitahuan pengajuan izin yang perlu disetujui. Boleh kosong.')
                            ->rule(fn () => function (string $atribut, mixed $nilai, \Closure $gagal) {
                                if (filled($nilai) && NomorWa::normalisasi((string) $nilai, app(PengaturanFonnte::class)->kodeNegara()) === null) {
                                    $gagal('Nomor WhatsApp tidak valid. Contoh: 081234567890.');
                                }
                            })
                            ->dehydrateStateUsing(fn ($state) => filled($state) ? (NomorWa::normalisasi((string) $state, app(PengaturanFonnte::class)->kodeNegara()) ?? $state) : null),
                        TextInput::make('nuptk')->label('NUPTK')->maxLength(30)->helperText('Boleh kosong.'),
                        Select::make('agama')->label('Agama')->options(Agama::opsi())->placeholder('—')
                            ->helperText('Dipakai untuk guru Pendidikan Agama: jadwal agama dibagi per agama siswa.'),
                        Select::make('jk')->label('Jenis kelamin')->options(['L' => 'Laki-laki', 'P' => 'Perempuan']),
                        TextInput::make('tempat_lahir')->label('Tempat lahir')->maxLength(255),
                        DatePicker::make('tanggal_lahir')->label('Tanggal lahir')->displayFormat('d-m-Y'),
                    ]),
                Section::make('Kepegawaian')
                    ->columns(2)
                    ->schema([
                        TextInput::make('status_kepegawaian')->label('Status kepegawaian')
                            ->datalist(Guru::STATUS_KEPEGAWAIAN),
                        DatePicker::make('tmt_sekolah')->label('TMT di sekolah ini')->displayFormat('d-m-Y')
                            ->helperText('Tanggal mulai bertugas di sekolah ini.'),
                        TextInput::make('jenis_ptk')->label('Jenis PTK')->maxLength(255)->datalist(Guru::JENIS_PTK),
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
