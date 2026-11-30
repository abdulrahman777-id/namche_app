<?php

namespace App\Filament\Resources\PiketPenggantis;

use App\Filament\Concerns\UntukPengelolaJadwal;
use App\Filament\Resources\PiketPenggantis\Pages\ManagePiketPenggantis;
use App\Models\Guru;
use App\Models\PiketPengganti;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PiketPenggantiResource extends Resource
{
    use UntukPengelolaJadwal;

    protected static ?string $model = PiketPengganti::class;

    protected static ?string $modelLabel = 'piket pengganti';

    protected static ?string $pluralModelLabel = 'piket pengganti';

    protected static ?string $navigationLabel = 'Piket pengganti per tanggal';

    protected static ?int $navigationSort = 5;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowPath;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                DatePicker::make('tanggal')->label('Tanggal')->required()->displayFormat('d-m-Y')
                    ->helperText('Pada tanggal ini, guru di bawah MENIMPA jadwal piket tetap (hanya untuk tanggal itu).'),
                Select::make('guru_id')->label('Guru piket pengganti')->required()->searchable()
                    ->options(fn () => Guru::query()->orderBy('nama')->pluck('nama', 'id')->all())
                    ->unique(ignoreRecord: true, modifyRuleUsing: fn ($rule, $get) => $rule->where('tanggal', $get('tanggal')))
                    ->validationMessages(['unique' => 'Guru ini sudah menjadi piket pengganti pada tanggal tersebut.']),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('tanggal')->label('Tanggal')->date('d-m-Y')->sortable(),
                TextColumn::make('guru.nama')->label('Guru piket pengganti')->searchable(),
            ])
            ->filters([

            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->defaultSort('tanggal', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePiketPenggantis::route('/'),
        ];
    }
}
