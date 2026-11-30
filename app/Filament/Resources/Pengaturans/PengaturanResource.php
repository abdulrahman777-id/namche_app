<?php

namespace App\Filament\Resources\Pengaturans;

use App\Filament\Concerns\UntukPengelolaJadwal;
use App\Filament\Resources\Pengaturans\Pages\ManagePengaturans;
use App\Models\Pengaturan;
use App\Services\PengaturanSekolah;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PengaturanResource extends Resource
{
    use UntukPengelolaJadwal;

    protected static ?string $model = Pengaturan::class;

    protected static ?string $modelLabel = 'pengaturan';

    protected static ?string $pluralModelLabel = 'pengaturan';

    protected static ?string $navigationLabel = 'Pengaturan presensi dan izin';

    protected static ?int $navigationSort = 7;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    /** @return array<string, string> kunci => label */
    public static function definisi(): array
    {
        return [
            'presensi.batas_isi_hari' => 'Batas guru mengisi presensi (hari setelah tanggal sesi)',
            'izin.batas_susulan_hari' => 'Batas izin susulan (hari setelah tanggal ketidakhadiran)',
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nilai')->label('Nilai (hari)')->numeric()->integer()->minValue(0)->maxValue(30)->required()
                ->helperText('Kosongkan tidak diperbolehkan; nilai bawaan PRD: presensi H+1, izin susulan H+3.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->whereIn('kunci', array_keys(self::definisi())))
            ->columns([
                TextColumn::make('kunci')->label('Pengaturan')->formatStateUsing(fn (string $state) => self::definisi()[$state] ?? $state)->wrap(),
                TextColumn::make('nilai_berlaku')->label('Nilai berlaku')
                    ->state(fn (Pengaturan $record) => app(PengaturanSekolah::class)->angka($record->kunci))
                    ->suffix(' hari'),
                TextColumn::make('bawaan')->label('Bawaan')->state(fn (Pengaturan $record) => config('sekolah.'.$record->kunci))->suffix(' hari'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePengaturans::route('/'),
        ];
    }
}
