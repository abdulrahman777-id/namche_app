<?php

namespace App\Filament\Resources\HariLiburs;

use App\Actions\Sesi\TandaiHariLibur;
use App\Filament\Concerns\UntukPengelolaJadwal;
use App\Filament\Resources\HariLiburs\Pages\ManageHariLiburs;
use App\Models\HariLibur;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class HariLiburResource extends Resource
{
    use UntukPengelolaJadwal;

    protected static ?string $model = HariLibur::class;

    protected static ?string $modelLabel = 'hari libur';

    protected static ?string $pluralModelLabel = 'hari libur';

    protected static ?string $navigationLabel = 'Hari libur';

    protected static ?int $navigationSort = 7;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSun;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            DatePicker::make('tanggal')->label('Tanggal')->required()->displayFormat('d-m-Y')->unique(ignoreRecord: true)
                ->helperText('Sesi pada tanggal ini tidak dibentuk. Sesi kosong yang sudah ada dihapus; yang sudah berisi presensi dipertahankan.'),
            TextInput::make('keterangan')->label('Keterangan')->maxLength(255),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('tanggal')->label('Tanggal')->date('l, d-m-Y')->sortable(),
                TextColumn::make('keterangan')->label('Keterangan')->placeholder('—'),
                TextColumn::make('kalender_id')->label('Sumber')->formatStateUsing(fn ($state) => $state === null ? 'Manual' : 'Kalender akademik')->badge()->color(fn ($state) => $state === null ? 'gray' : 'primary'),
            ])
            ->recordActions([
                Action::make('batalkan')
                    ->label('Batalkan libur')
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (HariLibur $record) => $record->kalender_id === null)
                    ->action(function (HariLibur $record) {
                        $dibentuk = app(TandaiHariLibur::class)->batalkan($record);
                        Notification::make()->title('Hari libur dibatalkan. '.$dibentuk.' sesi dibentuk kembali.')->success()->send();
                    }),
            ])
            ->defaultSort('tanggal', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageHariLiburs::route('/'),
        ];
    }
}
