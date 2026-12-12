<?php

namespace App\Filament\Resources\TahunAjarans;

use App\Actions\Akademik\AktifkanTahunAjaran;
use App\Filament\Clusters\PeriodeAkademik\PeriodeAkademikCluster;
use App\Filament\Concerns\UntukPengelolaDataInduk;
use App\Filament\Resources\TahunAjarans\Pages\ManageTahunAjarans;
use App\Models\TahunAjaran;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TahunAjaranResource extends Resource
{
    use UntukPengelolaDataInduk;

    protected static ?string $model = TahunAjaran::class;

    protected static ?string $modelLabel = 'tahun ajaran';

    protected static ?string $pluralModelLabel = 'tahun ajaran';

    protected static ?string $navigationLabel = 'Tahun ajaran';

    protected static ?int $navigationSort = 1;

    protected static ?string $cluster = PeriodeAkademikCluster::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('nama')->label('Tahun ajaran')->required()->maxLength(255)
                    ->unique(ignoreRecord: true)->helperText('Contoh: 2026/2027.'),
                DatePicker::make('tanggal_mulai')->label('Tanggal mulai')->required()->displayFormat('d-m-Y'),
                DatePicker::make('tanggal_selesai')->label('Tanggal selesai')->required()->displayFormat('d-m-Y')->afterOrEqual('tanggal_mulai'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nama')->label('Tahun ajaran')->searchable()->sortable(),
                TextColumn::make('tanggal_mulai')->label('Mulai')->date('d-m-Y'),
                TextColumn::make('tanggal_selesai')->label('Selesai')->date('d-m-Y'),
                IconColumn::make('aktif')->label('Aktif')->boolean(),
            ])
            ->filters([

            ])
            ->recordActions([
                Action::make('aktifkan')
                    ->label('Jadikan aktif')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->requiresConfirmation()
                    ->modalDescription('Hanya satu tahun ajaran yang aktif. Semester aktif sebelumnya dinonaktifkan.')
                    ->visible(fn (TahunAjaran $record) => ! $record->aktif)
                    ->action(function (TahunAjaran $record) {
                        app(AktifkanTahunAjaran::class)->jalankan($record);
                        Notification::make()->title('Tahun ajaran '.$record->nama.' sekarang aktif.')->success()->send();
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageTahunAjarans::route('/'),
        ];
    }
}
