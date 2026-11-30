<?php

namespace App\Filament\Resources\Impors;

use App\Actions\Impor\AjukanPenerapanImpor;
use App\Filament\Concerns\UntukPengelolaDataInduk;
use App\Filament\Resources\Impors\Pages\ManageImpors;
use App\Models\Impor;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use InvalidArgumentException;

class ImporResource extends Resource
{
    use UntukPengelolaDataInduk;

    protected static ?string $model = Impor::class;

    protected static ?string $modelLabel = 'impor';

    protected static ?string $pluralModelLabel = 'impor Dapodik';

    protected static ?string $navigationLabel = 'Impor Dapodik';

    protected static ?int $navigationSort = 0;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUpTray;

    public static function canCreate(): bool
    {
        return false; // dibuat lewat aksi "Impor baru" (unggah, pratinjau, terapkan)
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->label('Waktu')->dateTime('d-m-Y H:i')->sortable(),
                TextColumn::make('jenis')->label('Jenis')->badge(),
                TextColumn::make('nama_file')->label('File')->limit(30),
                TextColumn::make('status')->label('Status')->badge()
                    ->color(fn (string $state) => match ($state) {
                        'selesai' => 'success',
                        'gagal' => 'danger',
                        'antre', 'berjalan' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('ringkasan.baru')->label('Baru')->placeholder('—'),
                TextColumn::make('ringkasan.berubah')->label('Berubah')->placeholder('—'),
                TextColumn::make('ringkasan.tetap')->label('Tetap')->placeholder('—'),
                TextColumn::make('ringkasan.bermasalah')->label('Bermasalah')->placeholder('—'),
            ])
            ->recordActions([
                Action::make('ringkasan')
                    ->label('Ringkasan')
                    ->icon(Heroicon::OutlinedEye)
                    ->modalHeading('Ringkasan impor')
                    ->modalWidth('5xl')
                    ->modalContent(fn (Impor $record) => view('filament.impor.ringkasan', ['impor' => $record]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup'),
                Action::make('terapkan')
                    ->label('Terapkan')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalDescription('Data akan ditambah/diubah sesuai pratinjau. Baris bermasalah dilewati. Proses berjalan di latar belakang.')
                    ->visible(fn (Impor $record) => $record->status === 'pratinjau')
                    ->action(function (Impor $record) {
                        try {
                            app(AjukanPenerapanImpor::class)->jalankan($record);
                            Notification::make()->title('Impor dijadwalkan. Muat ulang halaman untuk melihat statusnya.')->success()->send();
                        } catch (InvalidArgumentException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('masalah')
                    ->label('Unduh laporan masalah')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->color('gray')
                    ->visible(fn (Impor $record) => ! empty($record->masalah))
                    ->url(fn (Impor $record) => route('impor.masalah', $record)),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageImpors::route('/'),
        ];
    }
}
