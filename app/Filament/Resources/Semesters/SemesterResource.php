<?php

namespace App\Filament\Resources\Semesters;

use App\Actions\Akademik\AktifkanSemester;
use App\Filament\Clusters\PeriodeAkademik\PeriodeAkademikCluster;
use App\Filament\Concerns\UntukPengelolaDataInduk;
use App\Filament\Resources\Semesters\Pages\ManageSemesters;
use App\Models\Semester;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use InvalidArgumentException;

class SemesterResource extends Resource
{
    use UntukPengelolaDataInduk;

    protected static ?string $model = Semester::class;

    protected static ?string $modelLabel = 'semester';

    protected static ?string $pluralModelLabel = 'semester';

    protected static ?string $navigationLabel = 'Semester';

    protected static ?int $navigationSort = 2;

    protected static ?string $cluster = PeriodeAkademikCluster::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendar;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Select::make('tahun_ajaran_id')->label('Tahun ajaran')->relationship('tahunAjaran', 'nama')->required(),
                Select::make('nama')->label('Semester')->required()->options(['Ganjil' => 'Ganjil', 'Genap' => 'Genap']),
                DatePicker::make('tanggal_mulai')->label('Tanggal mulai')->required()->displayFormat('d-m-Y'),
                DatePicker::make('tanggal_selesai')->label('Tanggal selesai')->required()->displayFormat('d-m-Y')->afterOrEqual('tanggal_mulai'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('tahunAjaran.nama')->label('Tahun ajaran')->sortable(),
                TextColumn::make('nama')->label('Semester'),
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
                    ->visible(fn (Semester $record) => ! $record->aktif)
                    ->action(function (Semester $record) {
                        try {
                            app(AktifkanSemester::class)->jalankan($record);
                            Notification::make()->title('Semester '.$record->nama.' sekarang aktif.')->success()->send();
                        } catch (InvalidArgumentException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();
                        }
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSemesters::route('/'),
        ];
    }
}
