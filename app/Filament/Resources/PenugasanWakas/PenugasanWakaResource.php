<?php

namespace App\Filament\Resources\PenugasanWakas;

use App\Filament\Clusters\Penugasan\PenugasanCluster;
use App\Filament\Concerns\UntukPengelolaDataInduk;
use App\Filament\Resources\PenugasanWakas\Pages\ManagePenugasanWakas;
use App\Models\Guru;
use App\Models\PenugasanWaka;
use App\Models\TahunAjaran;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PenugasanWakaResource extends Resource
{
    use UntukPengelolaDataInduk;

    protected static ?string $model = PenugasanWaka::class;

    protected static ?string $modelLabel = 'penugasan waka';

    protected static ?string $pluralModelLabel = 'penugasan waka';

    protected static ?string $navigationLabel = 'Wakil kepala sekolah';

    protected static ?int $navigationSort = 5;

    protected static ?string $cluster = PenugasanCluster::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedStar;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Select::make('tahun_ajaran_id')->label('Tahun ajaran')->relationship('tahunAjaran', 'nama')
                    ->default(fn () => TahunAjaran::aktif()?->id)->required(),
                Select::make('guru_id')->label('Guru')->options(fn () => Guru::query()->orderBy('nama')->pluck('nama', 'id')->all())->searchable()->required(),
                Select::make('bidang_id')->label('Bidang')->relationship('bidang', 'nama')->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('guru.nama')->label('Guru')->searchable(),
                TextColumn::make('bidang.nama')->label('Bidang'),
                TextColumn::make('tahunAjaran.nama')->label('Tahun ajaran'),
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
            'index' => ManagePenugasanWakas::route('/'),
        ];
    }
}
