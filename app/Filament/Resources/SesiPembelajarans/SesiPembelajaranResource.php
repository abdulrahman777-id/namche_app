<?php

namespace App\Filament\Resources\SesiPembelajarans;

use App\Actions\Sesi\TugaskanGuruPengganti;
use App\Enums\Izin;
use App\Exceptions\BentrokJadwal;
use App\Filament\Resources\SesiPembelajarans\Pages\ManageSesiPembelajarans;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\SesiPembelajaran;
use App\Models\TahunAjaran;
use App\Services\Modul\AksesModul;
use App\Services\Modul\RegistriModul;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;

class SesiPembelajaranResource extends Resource
{
    protected static ?string $model = SesiPembelajaran::class;

    protected static ?string $modelLabel = 'sesi pembelajaran';

    protected static ?string $pluralModelLabel = 'sesi pembelajaran';

    protected static ?string $navigationLabel = 'Sesi pembelajaran';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    public static function canAccess(): bool
    {
        return (auth()->user()?->can(Izin::TugaskanGuruPengganti->value) ?? false) && app(AksesModul::class)->punyaSaya(RegistriModul::PRESENSI_JURNAL);
    }

    public static function canCreate(): bool
    {
        return false; // sesi dibentuk dari jadwal (scheduler atau aksi "Bentuk sesi")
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
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['kelas', 'guruAktual', 'jadwal.guru', 'jadwal.mataPelajaran', 'jadwal.jamPelajaran']))
            ->columns([
                TextColumn::make('tanggal')->label('Tanggal')->date('d-m-Y')->sortable(),
                TextColumn::make('jadwal.jamPelajaran.urutan')->label('Jam ke-'),
                TextColumn::make('kelas.nama')->label('Kelas')->searchable(),
                TextColumn::make('jadwal.mataPelajaran.nama')->label('Mata pelajaran'),
                TextColumn::make('jadwal.guru.nama')->label('Guru terjadwal')->toggleable(),
                TextColumn::make('guruAktual.nama')->label('Guru mengajar')->searchable()
                    ->description(fn (SesiPembelajaran $r) => $r->adaGuruPengganti() ? 'Pengganti' : null),
                TextColumn::make('status')->label('Status')->badge()
                    ->color(fn (string $state) => match ($state) {
                        'selesai' => 'success',
                        'terisi' => 'info',
                        default => 'warning',
                    })
                    ->formatStateUsing(fn (string $state) => ['belum' => 'Belum diisi', 'terisi' => 'Terisi', 'selesai' => 'Selesai'][$state] ?? $state),
                TextColumn::make('diisi_pada')->label('Diisi pada')->dateTime('d-m-Y H:i')->placeholder('—')->toggleable(),
            ])
            ->filters([
                Filter::make('tanggal')->label('Tanggal')
                    ->schema([
                        DatePicker::make('dari')->label('Dari')->displayFormat('d-m-Y'),
                        DatePicker::make('sampai')->label('Sampai')->displayFormat('d-m-Y'),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['dari'] ?? null, fn ($q, $v) => $q->whereDate('tanggal', '>=', $v))
                        ->when($data['sampai'] ?? null, fn ($q, $v) => $q->whereDate('tanggal', '<=', $v))),
                SelectFilter::make('status')->label('Status')
                    ->options(['belum' => 'Belum diisi', 'terisi' => 'Terisi', 'selesai' => 'Selesai']),
                SelectFilter::make('kelas_id')->label('Kelas')
                    ->options(fn () => Kelas::query()->where('tahun_ajaran_id', TahunAjaran::aktif()?->id)->orderBy('nama')->pluck('nama', 'id')->all()),
                SelectFilter::make('guru_id_aktual')->label('Guru mengajar')->searchable()
                    ->options(fn () => Guru::query()->orderBy('nama')->pluck('nama', 'id')->all()),
            ])
            ->recordActions([
                Action::make('tugaskan_pengganti')
                    ->label('Guru pengganti')
                    ->icon(Heroicon::OutlinedArrowsRightLeft)
                    ->visible(fn (SesiPembelajaran $record) => $record->status !== SesiPembelajaran::SELESAI)
                    ->schema([
                        Select::make('guru_id')->label('Guru yang mengajar')->required()->searchable()
                            ->options(fn () => Guru::query()->orderBy('nama')->pluck('nama', 'id')->all())
                            ->helperText('Pilih guru terjadwal untuk membatalkan penggantian.'),
                    ])
                    ->fillForm(fn (SesiPembelajaran $record) => ['guru_id' => $record->guru_id_aktual])
                    ->action(function (SesiPembelajaran $record, array $data) {
                        try {
                            app(TugaskanGuruPengganti::class)->jalankan($record, Guru::query()->findOrFail($data['guru_id']), auth()->user());
                            Notification::make()->title('Guru pengajar sesi diperbarui.')->success()->send();
                        } catch (BentrokJadwal|AuthorizationException $e) {
                            Notification::make()->title('Tidak dapat menugaskan')->body($e->getMessage())->danger()->send();
                        }
                    }),
            ])
            ->defaultSort('tanggal', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSesiPembelajarans::route('/'),
        ];
    }
}
