<?php

namespace App\Filament\Resources\JadwalPikets;

use App\Enums\Hari;
use App\Filament\Concerns\UntukPengelolaJadwal;
use App\Filament\Resources\JadwalPikets\Pages\ManageJadwalPikets;
use App\Models\Guru;
use App\Models\JadwalPiket;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class JadwalPiketResource extends Resource
{
    use UntukPengelolaJadwal;

    protected static ?string $model = JadwalPiket::class;

    protected static ?string $modelLabel = 'jadwal piket tetap';

    protected static ?string $pluralModelLabel = 'jadwal piket tetap';

    protected static ?string $navigationLabel = 'Jadwal piket tetap';

    protected static ?int $navigationSort = 4;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Select::make('hari')->label('Hari')->required()->options(Hari::opsi()),
                Select::make('guru_id')->label('Guru piket')->required()->searchable()
                    ->options(fn () => Guru::query()->orderBy('nama')->pluck('nama', 'id')->all())
                    ->unique(ignoreRecord: true, modifyRuleUsing: fn ($rule, $get) => $rule->where('hari', $get('hari')))
                    ->validationMessages(['unique' => 'Guru ini sudah dijadwalkan piket pada hari tersebut.']),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('hari')->label('Hari')->formatStateUsing(fn ($state) => Hari::tryFrom((int) $state)?->label())->sortable(),
                TextColumn::make('guru.nama')->label('Guru piket')->searchable(),
            ])
            ->filters([
                SelectFilter::make('hari')->label('Hari')->options(Hari::opsi()),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->defaultSort('hari');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageJadwalPikets::route('/'),
        ];
    }
}
