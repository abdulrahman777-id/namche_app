<?php

namespace App\Filament\Resources\GuruMapels;

use App\Filament\Clusters\Penugasan\PenugasanCluster;
use App\Filament\Concerns\UntukPengelolaDataInduk;
use App\Filament\Resources\GuruMapels\Pages\ManageGuruMapels;
use App\Models\Guru;
use App\Models\GuruMengajar;
use App\Models\MataPelajaran;
use BackedEnum;
use Closure;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Guru mapel: mata pelajaran yang dapat diampu setiap guru (satu guru boleh lebih dari satu mapel).
 * Satu baris per guru; daftar mapel diubah lewat kotak pilihan ganda.
 */
class GuruMapelResource extends Resource
{
    use UntukPengelolaDataInduk;

    protected static ?string $model = Guru::class;

    protected static ?string $slug = 'guru-mapel';

    protected static ?string $modelLabel = 'guru mapel';

    protected static ?string $pluralModelLabel = 'guru mapel';

    protected static ?string $navigationLabel = 'Guru mapel';

    protected static ?int $navigationSort = 1;

    protected static ?string $cluster = PenugasanCluster::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('mataPelajaran')->label('Mata pelajaran yang diampu')
                ->relationship('mataPelajaran', 'nama', fn (Builder $query) => $query->orderBy('nama'))
                ->multiple()->preload()->searchable()
                ->helperText('Seorang guru boleh mengampu lebih dari satu mata pelajaran.')
                ->rules([
                    fn (?Model $record): Closure => function (string $attribute, mixed $value, Closure $gagal) use ($record) {
                        // Mapel yang dilepas tidak boleh masih dipakai di penugasan kelas (Guru mengajar).
                        if (! $record) {
                            return;
                        }
                        $dipakai = GuruMengajar::query()->where('guru_id', $record->getKey())
                            ->whereNotIn('mata_pelajaran_id', (array) $value)
                            ->with('mataPelajaran')->get()->pluck('mataPelajaran.nama')->unique();
                        if ($dipakai->isNotEmpty()) {
                            $gagal('Mata pelajaran masih dipakai di Guru mengajar: '.$dipakai->implode(', ').'. Hapus penugasan kelasnya dulu.');
                        }
                    },
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('mataPelajaran'))
            ->columns([
                TextColumn::make('nama')->label('Guru')->searchable()->sortable(),
                TextColumn::make('mataPelajaran.nama')->label('Mata pelajaran')->badge()->placeholder('Belum ditugaskan')
                    ->listWithLineBreaks(false)->wrap(),
            ])
            ->filters([
                SelectFilter::make('mapel')->label('Mata pelajaran')
                    ->options(fn () => MataPelajaran::query()->orderBy('nama')->pluck('nama', 'id')->all())
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null)
                        ? $query->whereHas('mataPelajaran', fn (Builder $q) => $q->whereKey($data['value']))
                        : $query),
                SelectFilter::make('belum')->label('Status')
                    ->options(['belum' => 'Belum punya mata pelajaran'])
                    ->query(fn (Builder $query, array $data) => ($data['value'] ?? null) === 'belum' ? $query->whereDoesntHave('mataPelajaran') : $query),
            ])
            ->recordActions([
                EditAction::make()->label('Atur mapel'),
            ])
            ->defaultSort('nama');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageGuruMapels::route('/'),
        ];
    }
}
