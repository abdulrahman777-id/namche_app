<?php

namespace App\Filament\Resources\MataPelajarans;

use App\Filament\Concerns\UntukPengelolaJadwal;
use App\Filament\Resources\MataPelajarans\Pages\ManageMataPelajarans;
use App\Models\MataPelajaran;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MataPelajaranResource extends Resource
{
    use UntukPengelolaJadwal;

    protected static ?string $model = MataPelajaran::class;

    protected static ?string $modelLabel = 'mata pelajaran';

    protected static ?string $pluralModelLabel = 'mata pelajaran';

    protected static ?string $navigationLabel = 'Mata pelajaran';

    protected static ?int $navigationSort = 4;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    /** Hak akses tetap lewat kelola-jadwal-piket; hanya letak menunya di Data Induk. */
    public static function getNavigationGroup(): ?string
    {
        return 'Data Induk';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('nama')->label('Nama mata pelajaran')->required()->maxLength(255)->unique(ignoreRecord: true),
                TextInput::make('kode')->label('Kode')->maxLength(30)->unique(ignoreRecord: true)->helperText('Opsional, mis. MTK.'),
                TextInput::make('kode_asc')->label('Kode aSc')->maxLength(50)->helperText('Disiapkan untuk impor aSc Timetables kelak.'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nama')->label('Mata pelajaran')->searchable()->sortable(),
                TextColumn::make('kode')->label('Kode')->placeholder('—')->searchable(),
                TextColumn::make('kode_asc')->label('Kode aSc')->placeholder('—')->toggleable(),
            ])
            ->filters([

            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->defaultSort('nama');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageMataPelajarans::route('/'),
        ];
    }
}
