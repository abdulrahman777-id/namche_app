<?php

namespace App\Filament\Pemantauan\Pages;

use App\Actions\Sesi\TugaskanGuruPengganti;
use App\Exceptions\BentrokJadwal;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\SesiPembelajaran;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\Modul\AksesModul;
use App\Services\Modul\RegistriModul;
use App\Services\Supervisi\LingkupSupervisi;
use App\Services\Supervisi\SupervisiSesi;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Supervisi pengisian sesi mengajar (desktop). Guru yang mengisi presensi dan kemajuan kelas dianggap mengajar;
 * yang tidak mengisi dianggap jam kosong. Cakupan "tindak lanjut" (TU, Waka non-Kurikulum) hanya melihat jam kosong.
 */
class SupervisiMengajar extends Page implements HasSchemas, HasTable
{
    use InteractsWithSchemas;
    use InteractsWithTable;

    protected string $view = 'filament.pemantauan.tabel';

    protected static ?string $title = 'Supervisi mengajar';

    protected static ?string $navigationLabel = 'Supervisi mengajar';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'supervisi-mengajar';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && app(AksesModul::class)->punya($user, RegistriModul::PRESENSI_JURNAL)
            && app(LingkupSupervisi::class)->untuk($user) !== null;
    }

    private function lingkup(): ?string
    {
        $user = auth()->user();

        return $user instanceof User ? app(LingkupSupervisi::class)->untuk($user) : null;
    }

    private function penuh(): bool
    {
        return $this->lingkup() === LingkupSupervisi::PENUH;
    }

    /** @return Builder<SesiPembelajaran> */
    private function kueriSesi(): Builder
    {
        $rentang = $this->tableFilters['rentang'] ?? [];
        $tanggal = fn (mixed $v, Carbon $bawaan) => is_string($v) && $v !== '' ? Carbon::parse($v)->startOfDay() : $bawaan;
        $pilihan = fn (string $kunci): ?string => ($v = $this->tableFilters[$kunci]['value'] ?? null) !== null && $v !== '' ? (string) $v : null;

        $dari = $tanggal($rentang['dari'] ?? null, now()->subDays(6)->startOfDay());
        $sampai = $tanggal($rentang['sampai'] ?? null, now()->startOfDay());
        $kategori = $this->penuh() ? $pilihan('kategori') : 'belum_diisi';
        $guruId = $pilihan('guru') !== null ? (int) $pilihan('guru') : null;
        $kelasId = $pilihan('kelas') !== null ? (int) $pilihan('kelas') : null;

        $id = app(SupervisiSesi::class)->kueri($dari, $sampai, $guruId, $kelasId, $kategori)->reorder()->select('s.id');

        return SesiPembelajaran::query()
            ->whereIn('sesi_pembelajaran.id', $id)
            ->with(['kelas', 'guruAktual', 'jurnal', 'jadwal.guru', 'jadwal.mataPelajaran', 'jadwal.jamPelajaran'])
            ->orderByDesc('tanggal')
            ->orderBy(DB::raw('(select jp.urutan from jadwal_pelajaran j join jam_pelajaran jp on jp.id = j.jam_pelajaran_id where j.id = sesi_pembelajaran.jadwal_pelajaran_id)'))
            ->orderBy('kelas_id');
    }

    public function table(Table $table): Table
    {
        $supervisi = app(SupervisiSesi::class);
        $warna = ['belum_diisi' => 'danger', 'izin' => 'primary', 'pengganti' => 'info', 'terlambat' => 'warning', 'tepat_waktu' => 'success'];

        return $table
            ->query(fn () => $this->kueriSesi())
            ->columns([
                TextColumn::make('tanggal')->label('Tanggal')->date('d-m-Y'),
                TextColumn::make('jadwal.jamPelajaran.urutan')->label('Jam')->prefix('Jam '),
                TextColumn::make('kelas.nama')->label('Kelas'),
                TextColumn::make('jadwal.mataPelajaran.nama')->label('Mata pelajaran'),
                TextColumn::make('jadwal.guru.nama')->label('Guru terjadwal'),
                TextColumn::make('guruAktual.nama')->label('Guru mengajar')
                    ->state(fn (SesiPembelajaran $r) => $r->adaGuruPengganti() ? $r->guruAktual->nama : '—'),
                TextColumn::make('kategori')->label('Status')->badge()
                    ->state(fn (SesiPembelajaran $r) => SupervisiSesi::KATEGORI[$supervisi->kategoriSesi($r)] ?? '—')
                    ->color(fn (SesiPembelajaran $r) => $warna[$supervisi->kategoriSesi($r)] ?? 'gray'),
                TextColumn::make('kemajuan')->label('Kemajuan kelas')->visible(fn () => $this->penuh())
                    ->state(fn (SesiPembelajaran $r) => trim((string) $r->jurnal?->kemajuan_kelas) ?: '—')
                    ->limit(60)->tooltip(fn (SesiPembelajaran $r) => $r->jurnal?->kemajuan_kelas)->wrap(),
            ])
            ->filters([
                Filter::make('rentang')
                    ->schema([
                        DatePicker::make('dari')->label('Dari tanggal')->default(now()->subDays(6)->toDateString()),
                        DatePicker::make('sampai')->label('Sampai tanggal')->default(now()->toDateString()),
                    ])->columns(2)->columnSpan(2)->query(fn (Builder $q) => $q),
                SelectFilter::make('kategori')->label('Status')->options(SupervisiSesi::KATEGORI)->placeholder('Semua status')
                    ->visible(fn () => $this->penuh())->query(fn (Builder $q) => $q),
                SelectFilter::make('guru')->label('Guru')->searchable()->placeholder('Semua guru')
                    ->options(fn () => Guru::query()->orderBy('nama')->pluck('nama', 'id')->all())->query(fn (Builder $q) => $q),
                SelectFilter::make('kelas')->label('Kelas')->searchable()->placeholder('Semua kelas')
                    ->options(fn () => Kelas::query()->where('tahun_ajaran_id', TahunAjaran::aktif()?->id)->orderBy('nama')->pluck('nama', 'id')->all())->query(fn (Builder $q) => $q),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(5)
            ->deferFilters(false)
            ->recordActions([
                Action::make('pengganti')->label('Tugaskan pengganti')->icon(Heroicon::OutlinedUserPlus)
                    ->visible(fn (SesiPembelajaran $r) => in_array($supervisi->kategoriSesi($r), ['belum_diisi', 'izin'], true) && Gate::allows('tugaskanPengganti', $r))
                    ->schema([
                        Select::make('guru_id')->label('Guru pengganti')->required()->searchable()
                            ->options(fn () => Guru::query()->orderBy('nama')->pluck('nama', 'id')),
                    ])
                    ->action(function (SesiPembelajaran $record, array $data) {
                        try {
                            app(TugaskanGuruPengganti::class)->jalankan($record, Guru::query()->findOrFail((int) $data['guru_id']), auth()->user());
                        } catch (BentrokJadwal $e) {
                            Notification::make()->danger()->title($e->getMessage())->send();

                            return;
                        }
                        Notification::make()->success()->title('Guru pengganti ditetapkan')->send();
                    }),
            ])
            ->emptyStateHeading('Tidak ada sesi pada penyaringan ini')
            ->paginated([10, 25, 50]);
    }
}
