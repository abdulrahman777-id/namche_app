<?php

namespace App\Filament\Resources\Sekolahs;

use App\Filament\Concerns\UntukPengelolaDataInduk;
use App\Filament\Resources\Sekolahs\Pages\ManageSekolahs;
use App\Models\Sekolah;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SekolahResource extends Resource
{
    use UntukPengelolaDataInduk;

    protected static ?string $model = Sekolah::class;

    protected static ?string $modelLabel = 'data sekolah';

    protected static ?string $pluralModelLabel = 'data sekolah';

    protected static ?string $navigationLabel = 'Data sekolah';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice;

    public static function getNavigationGroup(): ?string
    {
        return 'Pengaturan';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('nama')->label('Nama sekolah')->required()->maxLength(255),
                TextInput::make('npsn')->label('NPSN')->maxLength(20),
                TextInput::make('kontak')->label('Kontak')->maxLength(255),
                Textarea::make('alamat')->label('Alamat')->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nama')->label('Nama sekolah'),
                TextColumn::make('npsn')->label('NPSN'),
                TextColumn::make('kontak')->label('Kontak')->placeholder('—'),
            ])
            ->filters([

            ])
            ->recordActions([

                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSekolahs::route('/'),
        ];
    }
}
