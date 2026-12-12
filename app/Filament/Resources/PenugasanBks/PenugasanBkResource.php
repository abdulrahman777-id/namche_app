<?php

namespace App\Filament\Resources\PenugasanBks;

use App\Filament\Clusters\Penugasan\PenugasanCluster;
use App\Filament\Concerns\UntukPengelolaDataInduk;
use App\Filament\Resources\PenugasanBks\Pages\ManagePenugasanBks;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\PenugasanBk;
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

class PenugasanBkResource extends Resource
{
    use UntukPengelolaDataInduk;

    protected static ?string $model = PenugasanBk::class;

    protected static ?string $modelLabel = 'penugasan guru BK';

    protected static ?string $pluralModelLabel = 'penugasan guru BK';

    protected static ?string $navigationLabel = 'Guru BK per kelas';

    protected static ?int $navigationSort = 2;

    protected static ?string $cluster = PenugasanCluster::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Select::make('tahun_ajaran_id')->label('Tahun ajaran')->relationship('tahunAjaran', 'nama')
                    ->default(fn () => TahunAjaran::aktif()?->id)->required(),
                Select::make('guru_id')->label('Guru')->options(fn () => Guru::query()->orderBy('nama')->pluck('nama', 'id')->all())->searchable()->required(),
                Select::make('kelas_id')->label('Kelas')->options(fn () => Kelas::query()->where('tahun_ajaran_id', TahunAjaran::aktif()?->id)->orderBy('nama')->pluck('nama', 'id')->all())->searchable()->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('guru.nama')->label('Guru')->searchable(),
                TextColumn::make('kelas.nama')->label('Kelas')->searchable(),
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
            'index' => ManagePenugasanBks::route('/'),
        ];
    }
}
