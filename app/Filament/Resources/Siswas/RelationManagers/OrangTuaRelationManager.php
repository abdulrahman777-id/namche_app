<?php

namespace App\Filament\Resources\Siswas\RelationManagers;

use App\Enums\Hubungan;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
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
                ->helperText('Verifikasi nomor dan normalisasi format 62… dikerjakan di Fase 6.'),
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
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
