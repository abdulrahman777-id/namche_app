<?php

namespace App\Filament\Resources\Ruangs;

use App\Enums\JenisRuang;
use App\Enums\KondisiRuang;
use App\Filament\Concerns\UntukPengelolaDataInduk;
use App\Filament\Resources\Ruangs\Pages\ManageRuangs;
use App\Models\Ruang;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class RuangResource extends Resource
{
    use UntukPengelolaDataInduk;

    protected static ?string $model = Ruang::class;

    protected static ?string $modelLabel = 'ruang';

    protected static ?string $pluralModelLabel = 'ruang';

    protected static ?string $navigationLabel = 'Ruang';

    protected static ?int $navigationSort = 5;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('nama')->label('Nama ruang')->required()->maxLength(255)->unique(ignoreRecord: true),
                TextInput::make('kode')->label('Kode')->maxLength(30)->unique(ignoreRecord: true)->helperText('Opsional, mis. R-101.'),
                Select::make('jenis')->label('Jenis ruang')->required()->options(JenisRuang::opsi())->native(false),
                TextInput::make('kapasitas')->label('Kapasitas (orang)')->numeric()->integer()->minValue(0)->maxValue(65000),
                TextInput::make('gedung_lantai')->label('Gedung/Lantai')->maxLength(255),
                Select::make('kondisi')->label('Kondisi')->options(KondisiRuang::opsi())->native(false),
                TextInput::make('luas')->label('Luas (m²)')->numeric()->minValue(0)->maxValue(999999)->step(0.01)->helperText('Opsional.'),
                Toggle::make('aktif')->label('Aktif dipakai')->default(true)->inline(false),
                Textarea::make('keterangan')->label('Keterangan')->rows(2)->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('kode')->label('Kode')->placeholder('—')->searchable()->sortable(),
                TextColumn::make('nama')->label('Nama ruang')->searchable()->sortable(),
                TextColumn::make('jenis')->label('Jenis')->badge()->formatStateUsing(fn (JenisRuang $state) => $state->label()),
                TextColumn::make('kapasitas')->label('Kapasitas')->placeholder('—')->sortable(),
                TextColumn::make('gedung_lantai')->label('Gedung/Lantai')->placeholder('—')->toggleable(),
                TextColumn::make('kondisi')->label('Kondisi')->placeholder('—')->formatStateUsing(fn (?KondisiRuang $state) => $state?->label())->toggleable(),
                TextColumn::make('luas')->label('Luas (m²)')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('aktif')->label('Aktif')->boolean(),
            ])
            ->filters([
                SelectFilter::make('jenis')->label('Jenis')->options(JenisRuang::opsi()),
                TernaryFilter::make('aktif')->label('Aktif'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                DeleteBulkAction::make(),
            ])
            ->defaultSort('nama');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageRuangs::route('/'),
        ];
    }
}
