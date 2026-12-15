<?php

namespace App\Filament\Resources\JadwalPelajarans;

use App\Enums\Agama;
use App\Enums\Hari;
use App\Filament\Concerns\UntukPengelolaJadwal;
use App\Filament\Resources\JadwalPelajarans\Pages\ManageJadwalPelajarans;
use App\Models\Guru;
use App\Models\JadwalPelajaran;
use App\Models\JamPelajaran;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\TahunAjaran;
use App\Services\Jadwal\CekBentrokJadwal;
use BackedEnum;
use Closure;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class JadwalPelajaranResource extends Resource
{
    use UntukPengelolaJadwal;

    protected static ?string $model = JadwalPelajaran::class;

    protected static ?string $modelLabel = 'jadwal pelajaran';

    protected static ?string $pluralModelLabel = 'jadwal pelajaran';

    protected static ?string $navigationLabel = 'Jadwal pelajaran';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTableCells;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Select::make('kelas_id')->label('Kelas')->required()->searchable()->live()
                    ->options(fn () => Kelas::query()->where('tahun_ajaran_id', TahunAjaran::aktif()?->id)->orderBy('nama')->pluck('nama', 'id')->all()),
                Select::make('hari')->label('Hari')->required()->live()->options(Hari::opsi()),
                Select::make('jam_pelajaran_id')->label('Jam')->required()->live()->helperText('Daftar jam mengikuti hari yang dipilih.')
                    ->options(fn (Get $get) => JamPelajaran::query()->pelajaran()->when(filled($get('hari')), fn ($q) => $q->untukHari((int) $get('hari')))->orderBy('urutan')->get()->mapWithKeys(fn (JamPelajaran $j) => [$j->id => $j->namaTampil()])->all()),
                Select::make('mata_pelajaran_id')->label('Mata pelajaran')->required()->searchable()
                    ->options(fn () => MataPelajaran::query()->orderBy('nama')->pluck('nama', 'id')->all()),
                Select::make('kelompok_agama')->label('Untuk siswa beragama')->options(Agama::opsi())->live()->placeholder('Semua siswa kelas')
                    ->helperText('Isi hanya untuk pelajaran yang dibagi per agama (mis. Pendidikan Agama): buat satu jadwal per guru pada jam yang sama, masing-masing untuk satu agama.'),
                Select::make('guru_id')->label('Guru pengajar')->required()->searchable()->live()
                    ->options(fn () => Guru::query()->orderBy('nama')->pluck('nama', 'id')->all())
                    ->rules([
                        fn (Get $get, ?Model $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get, $record) {
                            if (! filled($get('kelas_id')) || ! filled($get('hari')) || ! filled($get('jam_pelajaran_id')) || ! filled($value)) {
                                return;
                            }
                            // Deteksi bentrok guru dan kelas (FR-08).
                            foreach (app(CekBentrokJadwal::class)->cari((int) $get('kelas_id'), (int) $get('hari'), (int) $get('jam_pelajaran_id'), (int) $value, $record?->getKey(), filled($get('kelompok_agama')) ? (string) $get('kelompok_agama') : null) as $pesan) {
                                $fail($pesan);
                            }
                        },
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['kelas', 'mataPelajaran', 'guru', 'jamPelajaran']))
            ->columns([
                TextColumn::make('kelas.nama')->label('Kelas')->searchable()->sortable(),
                TextColumn::make('hari')->label('Hari')->formatStateUsing(fn ($state) => Hari::tryFrom((int) $state)?->label())->sortable(),
                TextColumn::make('jamPelajaran.urutan')->label('Jam ke-')->sortable(),
                TextColumn::make('jamPelajaran.jam_mulai')->label('Waktu')
                    ->state(fn ($record) => $record->jamPelajaran->mulai().'–'.$record->jamPelajaran->selesai()),
                TextColumn::make('mataPelajaran.nama')->label('Mata pelajaran')->searchable(),
                TextColumn::make('guru.nama')->label('Guru')->searchable(),
                TextColumn::make('kelompok_agama')->label('Agama')->badge()->placeholder('Semua')
                    ->formatStateUsing(fn ($state) => Agama::tryFrom((string) $state)?->label() ?? $state)->toggleable(),
            ])
            ->filters([
                SelectFilter::make('kelas_id')->label('Kelas')
                    ->options(fn () => Kelas::query()->where('tahun_ajaran_id', TahunAjaran::aktif()?->id)->orderBy('nama')->pluck('nama', 'id')->all()),
                SelectFilter::make('hari')->label('Hari')->options(Hari::opsi()),
                SelectFilter::make('guru_id')->label('Guru')->searchable()
                    ->options(fn () => Guru::query()->orderBy('nama')->pluck('nama', 'id')->all()),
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
            'index' => ManageJadwalPelajarans::route('/'),
        ];
    }
}
