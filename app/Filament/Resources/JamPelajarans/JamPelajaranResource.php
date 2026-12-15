<?php

namespace App\Filament\Resources\JamPelajarans;

use App\Enums\Hari;
use App\Filament\Concerns\UntukPengelolaJadwal;
use App\Filament\Resources\JamPelajarans\Pages\ManageJamPelajarans;
use App\Models\JamPelajaran;
use App\Models\JamPelajaran as Jam;
use App\Services\Jadwal\CekTumpangTindihJam;
use BackedEnum;
use Closure;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class JamPelajaranResource extends Resource
{
    use UntukPengelolaJadwal;

    protected static ?string $model = JamPelajaran::class;

    protected static ?string $modelLabel = 'jam pelajaran';

    protected static ?string $pluralModelLabel = 'jam pelajaran';

    protected static ?string $navigationLabel = 'Jam pelajaran';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('urutan')->label('Jam ke-')->required()->numeric()->minValue(0)->maxValue(20)
                    ->helperText('Nomor urut pada hari sekolah (0 = sebelum jam ke-1). Nomor boleh sama untuk kelompok hari yang berbeda, mis. Senin-Kamis dan Jumat.')
                    ->rules([
                        fn (Get $get, ?Model $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get, $record) {
                            $ada = JamPelajaran::query()->where('urutan', (int) $value)
                                ->where('hari_mulai', '<=', (int) ($get('hari_selesai') ?: 7))->where('hari_selesai', '>=', (int) ($get('hari_mulai') ?: 1))
                                ->when($record, fn ($q) => $q->whereKeyNot($record->getKey()))->first();
                            if ($ada) {
                                $fail('Jam ke-'.$value.' sudah dipakai pada '.$ada->hariTeks().'.');
                            }
                        },
                    ]),
                Select::make('jenis')->label('Jenis')->required()->default(Jam::PELAJARAN)
                    ->options([Jam::PELAJARAN => 'Pelajaran', Jam::ISTIRAHAT => 'Istirahat', Jam::KEGIATAN => 'Kegiatan (bukan pelajaran)']),
                Select::make('hari_mulai')->label('Berlaku dari hari')->required()->default(Hari::Senin->value)->options(Hari::opsi())->live(),
                Select::make('hari_selesai')->label('Sampai hari')->required()->default(Hari::Jumat->value)->options(Hari::opsi())->live()
                    ->rules([
                        fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get) {
                            if ((int) $value < (int) $get('hari_mulai')) {
                                $fail('Hari akhir tidak boleh sebelum hari awal.');
                            }
                        },
                    ]),
                TimePicker::make('jam_mulai')->label('Jam mulai')->required()->seconds(false),
                TimePicker::make('jam_selesai')->label('Jam selesai')->required()->seconds(false)
                    ->rules([
                        fn (Get $get, ?Model $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get, $record) {
                            $mulai = (string) $get('jam_mulai');
                            if ($mulai === '' || (string) $value === '') {
                                return;
                            }
                            foreach (app(CekTumpangTindihJam::class)->cari($mulai, (string) $value, $record?->getKey(), (int) ($get('hari_mulai') ?: 1), (int) ($get('hari_selesai') ?: 7)) as $pesan) {
                                $fail($pesan);
                            }
                        },
                    ]),
                TextInput::make('label')->label('Keterangan')->maxLength(255)->helperText('Opsional, mis. "Istirahat 1", "Tadarus".'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('hari_mulai')->label('Hari')->formatStateUsing(fn ($state, JamPelajaran $record) => $record->hariTeks())->sortable(),
                TextColumn::make('urutan')->label('Jam ke-')->sortable(),
                TextColumn::make('jam_mulai')->label('Mulai')->formatStateUsing(fn (?string $state) => substr((string) $state, 0, 5)),
                TextColumn::make('jam_selesai')->label('Selesai')->formatStateUsing(fn (?string $state) => substr((string) $state, 0, 5)),
                TextColumn::make('jenis')->label('Jenis')->badge()->color(fn (string $state) => match ($state) {
                    'istirahat' => 'gray', 'kegiatan' => 'warning', default => 'primary'
                }),
                TextColumn::make('label')->label('Keterangan')->placeholder('—'),
            ])
            ->filters([

            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->defaultSort(fn (Builder $query) => $query->orderBy('hari_mulai')->orderBy('jam_mulai'));

    }

    public static function getPages(): array
    {
        return [
            'index' => ManageJamPelajarans::route('/'),
        ];
    }
}
