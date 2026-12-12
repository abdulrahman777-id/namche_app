<?php

namespace App\Filament\Resources\NotifikasiWas;

use App\Enums\Izin;
use App\Enums\KejadianWa;
use App\Enums\StatusNotifikasi;
use App\Filament\Clusters\Whatsapp\WhatsappCluster;
use App\Filament\Resources\NotifikasiWas\Pages\ManageNotifikasiWas;
use App\Models\NotifikasiWa;
use App\Services\Fonnte\PengirimAntrean;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/** Log pengiriman WhatsApp dengan filter status dan kirim ulang untuk yang gagal (FR-15, FR-17). */
class NotifikasiWaResource extends Resource
{
    protected static ?string $model = NotifikasiWa::class;

    protected static ?string $modelLabel = 'pesan WhatsApp';

    protected static ?string $pluralModelLabel = 'log pengiriman WhatsApp';

    protected static ?string $navigationLabel = 'Log pengiriman';

    protected static ?int $navigationSort = 3;

    protected static ?string $cluster = WhatsappCluster::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    public static function canAccess(): bool
    {
        return auth()->user()?->can(Izin::PengaturanFonnte->value) ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('dijadwalkan_pada')->label('Dijadwalkan')->dateTime('d-m-Y H:i')->sortable(),
                TextColumn::make('kejadian')->label('Kejadian')->formatStateUsing(fn (KejadianWa $state) => $state->label())->wrap(),
                TextColumn::make('target')->label('Tujuan')->state(fn (NotifikasiWa $r) => $r->targetTersamar()),
                TextColumn::make('status')->label('Status')->badge()
                    ->color(fn (StatusNotifikasi $state) => match ($state) {
                        StatusNotifikasi::Terkirim => 'success',
                        StatusNotifikasi::Gagal => 'danger',
                        StatusNotifikasi::Mengirim => 'info',
                        default => 'warning',
                    })
                    ->formatStateUsing(fn (StatusNotifikasi $state) => $state->label()),
                TextColumn::make('percobaan')->label('Percobaan')->alignCenter(),
                TextColumn::make('terkirim_pada')->label('Terkirim')->dateTime('d-m-Y H:i')->placeholder('—')->toggleable(),
                TextColumn::make('respons')->label('Respons / alasan')->limit(50)->tooltip(fn (NotifikasiWa $r) => $r->respons)->placeholder('—')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')
                    ->options(collect(StatusNotifikasi::cases())->mapWithKeys(fn (StatusNotifikasi $s) => [$s->value => $s->label()])->all()),
                SelectFilter::make('kejadian')->label('Kejadian')
                    ->options(collect(KejadianWa::cases())->mapWithKeys(fn (KejadianWa $k) => [$k->value => $k->label()])->all()),
            ])
            ->recordActions([
                Action::make('lihat')->label('Isi pesan')->icon(Heroicon::OutlinedEye)->color('gray')
                    ->modalHeading('Isi pesan')->modalSubmitAction(false)->modalCancelActionLabel('Tutup')
                    ->modalContent(fn (NotifikasiWa $record) => view('filament.wa.isi-pesan', ['pesan' => $record])),
                Action::make('kirimUlang')->label('Kirim ulang')->icon(Heroicon::OutlinedArrowPath)
                    ->visible(fn (NotifikasiWa $record) => $record->status === StatusNotifikasi::Gagal)
                    ->requiresConfirmation()->modalDescription('Pesan dimasukkan kembali ke antrean dan dikirim pada putaran berikutnya.')
                    ->action(function (NotifikasiWa $record, PengirimAntrean $pengirim) {
                        $pengirim->kirimUlang($record);
                        Notification::make()->success()->title('Pesan diantrekan ulang')->send();
                    }),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ManageNotifikasiWas::route('/')];
    }
}
