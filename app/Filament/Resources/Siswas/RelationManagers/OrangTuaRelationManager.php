<?php

namespace App\Filament\Resources\Siswas\RelationManagers;

use App\Enums\Hubungan;
use App\Services\Fonnte\NomorWa;
use App\Services\Fonnte\PengaturanFonnte;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class OrangTuaRelationManager extends RelationManager
{
    protected static string $relationship = 'orangTua';

    protected static ?string $title = 'Orang tua';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('hubungan')->label('Hubungan')->required()
                ->options(collect(Hubungan::cases())->mapWithKeys(fn (Hubungan $h) => [$h->value => $h->label()])->all()),
            TextInput::make('nama')->label('Nama')->required()->maxLength(255),
            TextInput::make('pekerjaan')->label('Pekerjaan')->maxLength(255),
            TextInput::make('no_wa')->label('Nomor WhatsApp')->tel()->maxLength(20)
                ->helperText('Boleh diawali 08 atau 62; disimpan sebagai 62…. Mengganti nomor membatalkan verifikasi kecuali kotak di bawah dicentang.')
                ->rule(fn () => function (string $atribut, mixed $nilai, \Closure $gagal) {
                    if (filled($nilai) && NomorWa::normalisasi((string) $nilai, app(PengaturanFonnte::class)->kodeNegara()) === null) {
                        $gagal('Nomor WhatsApp tidak valid. Contoh: 081234567890.');
                    }
                }),
            Toggle::make('no_wa_terverifikasi_pada')->label('Tandai nomor terverifikasi')
                ->helperText('Untuk nomor yang sudah dipastikan milik orang tua. Notifikasi hanya dikirim ke nomor terverifikasi.')
                ->formatStateUsing(fn ($state) => filled($state))
                ->dehydrateStateUsing(fn ($state) => $state ? now() : null),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('nama')
            ->columns([
                TextColumn::make('hubungan')->label('Hubungan')->badge()
                    ->formatStateUsing(fn (Hubungan $state) => $state->label()),
                TextColumn::make('nama')->label('Nama'),
                TextColumn::make('pekerjaan')->label('Pekerjaan')->placeholder('—'),
                TextColumn::make('no_wa')->label('WhatsApp')->placeholder('—'),
                IconColumn::make('no_wa_terverifikasi_pada')->label('Terverifikasi')->boolean()->state(fn ($record) => $record->no_wa_terverifikasi_pada !== null),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
