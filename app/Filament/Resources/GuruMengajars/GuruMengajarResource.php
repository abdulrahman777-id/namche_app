<?php

namespace App\Filament\Resources\GuruMengajars;

use App\Filament\Clusters\Penugasan\PenugasanCluster;
use App\Filament\Concerns\UntukPengelolaDataInduk;
use App\Filament\Resources\GuruMengajars\Pages\ManageGuruMengajars;
use App\Models\Guru;
use App\Models\GuruMengajar;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\TahunAjaran;
use BackedEnum;
use Closure;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Guru mengajar: kelas mana saja yang diampu seorang guru untuk mata pelajaran tertentu.
 * Mata pelajaran yang dapat dipilih dibatasi pada yang sudah ditetapkan di tab Guru mapel.
 */
class GuruMengajarResource extends Resource
{
    use UntukPengelolaDataInduk;

    protected static ?string $model = GuruMengajar::class;

    protected static ?string $slug = 'guru-mengajar';

    protected static ?string $modelLabel = 'penugasan mengajar';

    protected static ?string $pluralModelLabel = 'guru mengajar';

    protected static ?string $navigationLabel = 'Guru mengajar';

    protected static ?int $navigationSort = 2;

    protected static ?string $cluster = PenugasanCluster::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Select::make('guru_id')->label('Guru')
                    ->options(fn () => Guru::query()->orderBy('nama')->pluck('nama', 'id')->all())
                    ->searchable()->required()->live()
                    ->afterStateUpdated(fn (Set $set) => $set('mata_pelajaran_id', null)),
                Select::make('mata_pelajaran_id')->label('Mata pelajaran')
                    ->options(fn (Get $get) => $get('guru_id')
                        ? MataPelajaran::query()->whereHas('guru', fn (Builder $q) => $q->whereKey($get('guru_id')))->orderBy('nama')->pluck('nama', 'id')->all()
                        : [])
                    ->searchable()->required()->live()
                    ->helperText(fn (Get $get) => ! $get('guru_id')
                        ? 'Pilih guru dulu.'
                        : (MataPelajaran::query()->whereHas('guru', fn (Builder $q) => $q->whereKey($get('guru_id')))->exists()
                            ? 'Hanya mata pelajaran yang sudah ditetapkan untuk guru ini di tab Guru mapel.'
                            : 'Guru ini belum punya mata pelajaran. Atur dulu di tab Guru mapel.')),
                // Tambah: semua kelas tahun ajaran aktif sebagai kotak centang; tinggal dicentang. Yang sudah ditugaskan
                // untuk guru dan mata pelajaran terpilih ditandai "(sudah)" dan dilewati (tidak ganda) bila tetap dicentang.
                CheckboxList::make('kelas_ids')->label('Kelas (centang satu atau lebih)')
                    ->visible(fn (string $operation) => $operation === 'create')
                    ->options(fn (Get $get) => self::opsiKelasUntukTambah($get('guru_id'), $get('mata_pelajaran_id')))
                    ->columns(['default' => 2, 'sm' => 3, 'lg' => 4])
                    ->bulkToggleable()->searchable()->required()->columnSpanFull()
                    ->helperText('Kelas pada tahun ajaran aktif. Kelas bertanda "(sudah)" sudah ditugaskan untuk guru dan mata pelajaran ini dan tidak akan ditambah ulang.'),
                Select::make('kelas_id')->label('Kelas')
                    ->visible(fn (string $operation) => $operation !== 'create')
                    ->options(fn () => Kelas::query()->where('tahun_ajaran_id', TahunAjaran::aktif()?->id)->orderBy('tingkat')->orderBy('nama')->pluck('nama', 'id')->all())
                    ->searchable()->required()->columnSpanFull()
                    ->helperText('Kelas pada tahun ajaran aktif.')
                    ->rules([
                        fn (Get $get, ?Model $record, string $operation): Closure => function (string $attribute, mixed $value, Closure $gagal) use ($get, $record, $operation) {
                            if ($operation !== 'edit' || ! $record) {
                                return;
                            }
                            $ada = GuruMengajar::query()
                                ->where('guru_id', $get('guru_id'))->where('kelas_id', $value)
                                ->where('mata_pelajaran_id', $get('mata_pelajaran_id'))
                                ->whereKeyNot($record->getKey())->exists();
                            if ($ada) {
                                $gagal('Penugasan yang sama sudah ada.');
                            }
                        },
                    ]),
            ]);
    }

    /** @return array<int, string> id kelas => nama (ditandai "(sudah)" bila telah ditugaskan) */
    private static function opsiKelasUntukTambah(mixed $guruId, mixed $mapelId): array
    {
        $sudah = self::kelasSudahDitugaskan($guruId, $mapelId);

        return Kelas::query()->where('tahun_ajaran_id', TahunAjaran::aktif()?->id)->orderBy('tingkat')->orderBy('nama')->get(['id', 'nama'])
            ->mapWithKeys(fn (Kelas $k) => [$k->id => $k->nama.(in_array($k->id, $sudah, true) ? ' (sudah)' : '')])->all();
    }

    /** @return list<int> */
    private static function kelasSudahDitugaskan(mixed $guruId, mixed $mapelId): array
    {
        if (! $guruId || ! $mapelId) {
            return [];
        }

        return GuruMengajar::query()->where('guru_id', $guruId)->where('mata_pelajaran_id', $mapelId)
            ->pluck('kelas_id')->map(fn ($id) => (int) $id)->all();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['guru', 'kelas.tahunAjaran', 'mataPelajaran']))
            ->columns([
                TextColumn::make('guru.nama')->label('Guru')->searchable()->sortable(),
                TextColumn::make('mataPelajaran.nama')->label('Mata pelajaran')->searchable()->sortable(),
                TextColumn::make('kelas.nama')->label('Kelas')->searchable()->sortable(),
                TextColumn::make('kelas.tahunAjaran.nama')->label('Tahun ajaran'),
            ])
            ->filters([
                SelectFilter::make('tahun_ajaran')->label('Tahun ajaran')
                    ->options(fn () => TahunAjaran::query()->orderByDesc('nama')->pluck('nama', 'id')->all())
                    ->default(fn () => TahunAjaran::aktif()?->id)
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null)
                        ? $query->whereHas('kelas', fn (Builder $q) => $q->where('tahun_ajaran_id', $data['value']))
                        : $query),
                SelectFilter::make('guru_id')->label('Guru')
                    ->options(fn () => Guru::query()->orderBy('nama')->pluck('nama', 'id')->all())->searchable(),
                SelectFilter::make('mata_pelajaran_id')->label('Mata pelajaran')
                    ->options(fn () => MataPelajaran::query()->orderBy('nama')->pluck('nama', 'id')->all()),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                DeleteBulkAction::make(),
            ])
            ->defaultSort('guru.nama');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageGuruMengajars::route('/'),
        ];
    }
}
