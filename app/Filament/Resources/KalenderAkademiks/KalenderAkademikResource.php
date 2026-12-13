<?php

namespace App\Filament\Resources\KalenderAkademiks;

use App\Actions\Kalender\SinkronkanKalender;
use App\Filament\Concerns\UntukPengelolaJadwal;
use App\Filament\Resources\KalenderAkademiks\Pages\ManageKalenderAkademiks;
use App\Models\KalenderAkademik;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/** Kalender pendidikan: libur dan kegiatan sekolah dengan rentang tanggal. */
class KalenderAkademikResource extends Resource
{
    use UntukPengelolaJadwal;

    protected static ?string $model = KalenderAkademik::class;

    protected static ?string $modelLabel = 'entri kalender';

    protected static ?string $pluralModelLabel = 'kalender akademik';

    protected static ?string $navigationLabel = 'Kalender akademik';

    protected static ?int $navigationSort = 6;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('nama')->label('Kegiatan / hari libur')->required()->maxLength(255)->columnSpanFull(),
                DatePicker::make('tanggal_mulai')->label('Tanggal mulai')->required()->displayFormat('d-m-Y')->native(false),
                DatePicker::make('tanggal_selesai')->label('Tanggal selesai')->displayFormat('d-m-Y')->native(false)->afterOrEqual('tanggal_mulai')
                    ->helperText('Kosongkan bila hanya satu hari.'),
                Select::make('jenis')->label('Jenis')->required()->options(KalenderAkademik::opsiJenis())->default(KalenderAkademik::KEGIATAN)->native(false)->live()
                    ->helperText('Libur: sesi presensi pada tanggal itu tidak dibentuk (rentang tidak memuat Sabtu/Ahad).'),
                Toggle::make('meniadakan_kbm')->label('Meniadakan KBM')->inline(false)
                    ->visible(fn (Get $get) => $get('jenis') === KalenderAkademik::KEGIATAN)
                    ->helperText('Aktifkan untuk kegiatan yang menggantikan pelajaran biasa (mis. asesmen): sesi presensi tidak dibentuk.'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('tanggal_mulai')->label('Tanggal')->formatStateUsing(fn ($state, KalenderAkademik $record) => $record->rentangTeks())->sortable(),
                TextColumn::make('nama')->label('Kegiatan / hari libur')->searchable()->wrap(),
                TextColumn::make('jenis')->label('Jenis')->badge()->formatStateUsing(fn (string $state) => KalenderAkademik::opsiJenis()[$state] ?? $state)
                    ->color(fn (string $state) => $state === KalenderAkademik::LIBUR ? 'danger' : 'primary'),
                IconColumn::make('meniadakan_kbm')->label('Meniadakan KBM')->boolean()
                    ->state(fn (KalenderAkademik $record) => $record->meniadakanKbm()),
            ])
            ->filters([
                SelectFilter::make('jenis')->label('Jenis')->options(KalenderAkademik::opsiJenis()),
            ])
            ->recordActions([
                EditAction::make()->after(fn (KalenderAkademik $record) => self::sinkron($record)),
                DeleteAction::make()->using(function (KalenderAkademik $record): void {
                    app(SinkronkanKalender::class)->hapus($record);
                }),
            ])
            ->defaultSort('tanggal_mulai');
    }

    public static function sinkron(KalenderAkademik $record): void
    {
        $hari = app(SinkronkanKalender::class)->terapkan($record);
        if ($record->meniadakanKbm()) {
            Notification::make()->title($hari.' hari ditandai libur di Hari libur.')->success()->send();
        }
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageKalenderAkademiks::route('/'),
        ];
    }
}
