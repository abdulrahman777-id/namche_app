<?php

namespace App\Filament\Resources\PengajuanIzins;

use App\Enums\Izin;
use App\Enums\JenisIzin;
use App\Enums\StatusIzin;
use App\Filament\Resources\PengajuanIzins\Pages\ManagePengajuanIzins;
use App\Models\PengajuanIzin;
use App\Services\Modul\AksesModul;
use App\Services\Modul\RegistriModul;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Pemantauan perizinan untuk Admin/TU (hanya-baca). Persetujuan dilakukan wali kelas, Waka Kesiswaan, dan guru. */
class PengajuanIzinResource extends Resource
{
    protected static ?string $model = PengajuanIzin::class;

    protected static ?string $modelLabel = 'pengajuan izin';

    protected static ?string $pluralModelLabel = 'pengajuan izin';

    protected static ?string $navigationLabel = 'Perizinan';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    public static function canAccess(): bool
    {
        return (auth()->user()?->can(Izin::LihatPresensiSemua->value) ?? false) && app(AksesModul::class)->punyaSaya(RegistriModul::PRESENSI_JURNAL);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationGroup(): ?string
    {
        return 'Presensi';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['siswa', 'jam.jamPelajaran']))
            ->columns([
                TextColumn::make('created_at')->label('Diajukan')->dateTime('d-m-Y H:i')->sortable(),
                TextColumn::make('siswa.nama')->label('Siswa')->searchable(),
                TextColumn::make('jenis')->label('Jenis')->badge()->formatStateUsing(fn (JenisIzin $state) => $state->label()),
                TextColumn::make('tanggal_mulai')->label('Tanggal')->state(fn (PengajuanIzin $r) => $r->tanggalTampil())
                    ->description(fn (PengajuanIzin $r) => $r->jam->isEmpty() ? null : 'Jam ke-'.$r->jam->map(fn ($j) => $j->jamPelajaran->urutan)->sort()->join(', ')),
                TextColumn::make('status')->label('Status')->badge()
                    ->color(fn (StatusIzin $state) => match ($state) {
                        StatusIzin::Disetujui => 'success',
                        StatusIzin::Ditolak => 'danger',
                        StatusIzin::Dibatalkan => 'gray',
                        default => 'warning',
                    })
                    ->formatStateUsing(fn (StatusIzin $state) => $state->label()),
                TextColumn::make('alasan')->label('Alasan')->limit(40)->tooltip(fn (PengajuanIzin $r) => $r->alasan)->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')
                    ->options(collect(StatusIzin::cases())->mapWithKeys(fn (StatusIzin $s) => [$s->value => $s->label()])->all()),
                SelectFilter::make('jenis')->label('Jenis')
                    ->options(collect(JenisIzin::cases())->mapWithKeys(fn (JenisIzin $j) => [$j->value => $j->label()])->all()),
                Filter::make('tanggal')->label('Tanggal izin')
                    ->schema([
                        DatePicker::make('dari')->label('Dari')->displayFormat('d-m-Y'),
                        DatePicker::make('sampai')->label('Sampai')->displayFormat('d-m-Y'),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['dari'] ?? null, fn ($q, $v) => $q->whereDate('tanggal_selesai', '>=', $v))
                        ->when($data['sampai'] ?? null, fn ($q, $v) => $q->whereDate('tanggal_mulai', '<=', $v))),
            ])
            ->recordActions([
                Action::make('lampiran')
                    ->label('Lampiran')
                    ->icon(Heroicon::OutlinedPaperClip)
                    ->color('gray')
                    ->visible(fn (PengajuanIzin $r) => $r->lampiran !== null)
                    ->url(fn (PengajuanIzin $r) => route('izin.lampiran', $r), shouldOpenInNewTab: true),
                Action::make('detail')
                    ->label('Detail')
                    ->icon(Heroicon::OutlinedEye)
                    ->url(fn (PengajuanIzin $r) => route('izin.detail', $r), shouldOpenInNewTab: true),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePengajuanIzins::route('/'),
        ];
    }
}
