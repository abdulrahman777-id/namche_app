<?php

namespace App\Filament\Resources\PenugasanBks;

use App\Filament\Clusters\Penugasan\PenugasanCluster;
use App\Filament\Concerns\UntukPengelolaDataInduk;
use App\Filament\Resources\PenugasanBks\Pages\ManagePenugasanBks;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\PenugasanBk;
use App\Models\TahunAjaran;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PenugasanBkResource extends Resource
{
    use UntukPengelolaDataInduk;

    protected static ?string $model = PenugasanBk::class;

    protected static ?string $modelLabel = 'penugasan guru BK';

    protected static ?string $pluralModelLabel = 'penugasan guru BK';

    protected static ?string $navigationLabel = 'Guru BK per kelas';

    protected static ?int $navigationSort = 4;

    protected static ?string $cluster = PenugasanCluster::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Select::make('tahun_ajaran_id')->label('Tahun ajaran')->relationship('tahunAjaran', 'nama')
                    ->default(fn () => TahunAjaran::aktif()?->id)->required()->live(),
                Select::make('guru_id')->label('Guru BK')->options(fn () => Guru::query()->orderBy('nama')->pluck('nama', 'id')->all())
                    ->searchable()->required()->live(),
                // Tambah: semua kelas pada tahun ajaran terpilih sebagai kotak centang; kelas yang sudah ditugaskan
                // untuk guru ini ditandai "(sudah)" dan dilewati bila tetap dicentang. Ubah: pilihan satu kelas.
                CheckboxList::make('kelas_ids')->label('Kelas (centang satu atau lebih)')
                    ->visible(fn (string $operation) => $operation === 'create')
                    ->options(fn (Get $get) => self::opsiKelas($get('tahun_ajaran_id'), $get('guru_id')))
                    ->columns(['default' => 2, 'sm' => 3, 'lg' => 4])
                    ->bulkToggleable()->searchable()->required()->columnSpanFull()
                    ->helperText('Seorang guru BK dapat memegang beberapa kelas. Kelas bertanda "(sudah)" sudah ditugaskan untuk guru ini dan tidak akan ditambah ulang.'),
                Select::make('kelas_id')->label('Kelas')
                    ->visible(fn (string $operation) => $operation !== 'create')
                    ->options(fn (Get $get) => self::opsiKelas($get('tahun_ajaran_id'), null))
                    ->searchable()->required(),
            ]);
    }

    /** @return array<int, string> id kelas => nama (ditandai "(sudah)" bila guru sudah memegangnya) */
    public static function opsiKelas(mixed $tahunAjaranId, mixed $guruId): array
    {
        $sudah = $guruId && $tahunAjaranId
            ? PenugasanBk::query()->where('guru_id', $guruId)->where('tahun_ajaran_id', $tahunAjaranId)->pluck('kelas_id')->map(fn ($id) => (int) $id)->all()
            : [];

        return Kelas::query()->where('tahun_ajaran_id', $tahunAjaranId ?: TahunAjaran::aktif()?->id)->orderBy('tingkat')->orderBy('nama')->get(['id', 'nama'])
            ->mapWithKeys(fn (Kelas $k) => [$k->id => $k->nama.(in_array($k->id, $sudah, true) ? ' (sudah)' : '')])->all();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('guru.nama')->label('Guru')->searchable(),
                TextColumn::make('kelas.nama')->label('Kelas')->searchable(),
                TextColumn::make('tahunAjaran.nama')->label('Tahun ajaran'),
            ])
            ->filters([

            ])
            ->recordActions([

                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePenugasanBks::route('/'),
        ];
    }
}
