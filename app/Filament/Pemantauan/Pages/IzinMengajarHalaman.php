<?php

namespace App\Filament\Pemantauan\Pages;

use App\Actions\IzinMengajar\PutuskanIzinMengajar;
use App\Enums\Izin;
use App\Enums\JenisIzinMengajar;
use App\Enums\StatusIzin;
use App\Models\IzinMengajar;
use App\Models\User;
use App\Services\IzinMengajar\PenyetujuIzinMengajar;
use App\Services\Modul\AksesModul;
use App\Services\Modul\RegistriModul;
use App\Services\Supervisi\LingkupSupervisi;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** Izin tidak mengajar guru: Kepala Sekolah (atau Waka Kurikulum bila didelegasikan) memutuskan; pimpinan lain melihat. */
class IzinMengajarHalaman extends Page implements HasSchemas, HasTable
{
    use InteractsWithSchemas;
    use InteractsWithTable;

    protected string $view = 'filament.pemantauan.tabel';

    protected static ?string $title = 'Izin mengajar guru';

    protected static ?string $navigationLabel = 'Izin mengajar guru';

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'izin-mengajar';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && app(AksesModul::class)->punya($user, RegistriModul::PRESENSI_JURNAL)
            && (app(PenyetujuIzinMengajar::class)->boleh($user) || app(LingkupSupervisi::class)->untuk($user) === LingkupSupervisi::PENUH);
    }

    public static function getNavigationBadge(): ?string
    {
        $user = auth()->user();
        if (! $user instanceof User || ! app(PenyetujuIzinMengajar::class)->boleh($user)) {
            return null;
        }
        $n = IzinMengajar::query()->where('status', StatusIzin::Diajukan->value)->count();

        return $n > 0 ? (string) $n : null;
    }

    protected function getHeaderActions(): array
    {
        $penyetuju = app(PenyetujuIzinMengajar::class);

        return [
            Action::make('delegasi')
                ->label(fn () => 'Delegasi ke Waka Kurikulum: '.($penyetuju->delegasiAktif() ? 'aktif' : 'mati'))
                ->icon(Heroicon::OutlinedUserGroup)->color('gray')
                ->visible(fn () => auth()->user()?->can(Izin::SetujuiIzinMengajar->value) ?? false)
                ->requiresConfirmation()
                ->modalHeading(fn () => $penyetuju->delegasiAktif() ? 'Cabut delegasi?' : 'Delegasikan persetujuan?')
                ->modalDescription(fn () => $penyetuju->delegasiAktif()
                    ? 'Waka Kurikulum tidak lagi dapat memutuskan izin mengajar guru.'
                    : 'Waka Kurikulum dapat menyetujui atau menolak izin mengajar guru selama delegasi aktif (misalnya saat Kepala Sekolah berhalangan). Anda dapat mencabutnya kapan saja.')
                ->action(function () use ($penyetuju) {
                    $penyetuju->atur(auth()->user(), ! $penyetuju->delegasiAktif());
                    Notification::make()->success()->title($penyetuju->delegasiAktif() ? 'Delegasi diaktifkan' : 'Delegasi dicabut')->send();
                }),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => IzinMengajar::query()->with(['guru', 'pemutus'])->latest('id'))
            ->columns([
                TextColumn::make('guru.nama')->label('Guru')->searchable(),
                TextColumn::make('rentang')->label('Tanggal')->state(fn (IzinMengajar $r) => $r->rentangTampil())->wrap(),
                TextColumn::make('jenis')->label('Jenis')->formatStateUsing(fn (JenisIzinMengajar $state) => $state->label()),
                TextColumn::make('alasan')->label('Alasan')->limit(70)->tooltip(fn (IzinMengajar $r) => $r->alasan)->wrap(),
                TextColumn::make('lampiran')->label('Lampiran')
                    ->state(fn (IzinMengajar $r) => $r->lampiran === null ? '—' : 'Lihat')
                    ->url(fn (IzinMengajar $r) => $r->lampiran !== null && Gate::allows('lihat', $r) ? route('izin.mengajar.lampiran', $r) : null, shouldOpenInNewTab: true)
                    ->color(fn (IzinMengajar $r) => $r->lampiran === null ? 'gray' : 'primary'),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (StatusIzin $state) => $state->label())
                    ->color(fn (StatusIzin $state) => match ($state) {
                        StatusIzin::Disetujui => 'success', StatusIzin::Ditolak => 'danger', StatusIzin::Diajukan => 'warning', default => 'gray',
                    }),
                TextColumn::make('keputusan')->label('Diputuskan')
                    ->state(fn (IzinMengajar $r) => $r->pemutus ? $r->pemutus->name.' · '.$r->diputuskan_pada?->format('d-m-Y') : '—')
                    ->description(fn (IzinMengajar $r) => $r->catatan_keputusan),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')
                    ->options(collect(StatusIzin::cases())->mapWithKeys(fn (StatusIzin $s) => [$s->value => $s->label()])->all())
                    ->default(StatusIzin::Diajukan->value),
            ])
            ->recordActions([
                Action::make('setujui')->label('Setujui')->icon(Heroicon::OutlinedCheckCircle)->color('success')
                    ->visible(fn (IzinMengajar $r) => Gate::allows('putuskan', $r))
                    ->requiresConfirmation()->modalDescription('Sesi guru pada tanggal itu tidak akan dihitung jam kosong. Waka Kurikulum dapat menugaskan guru pengganti di Supervisi mengajar.')
                    ->action(fn (IzinMengajar $record) => $this->putuskan($record, true, null)),
                Action::make('tolak')->label('Tolak')->icon(Heroicon::OutlinedXCircle)->color('danger')
                    ->visible(fn (IzinMengajar $r) => Gate::allows('putuskan', $r))
                    ->schema([Textarea::make('catatan')->label('Alasan penolakan')->required()->maxLength(500)])
                    ->action(fn (IzinMengajar $record, array $data) => $this->putuskan($record, false, $data['catatan'] ?? null)),
            ])
            ->emptyStateHeading('Tidak ada pengajuan pada penyaringan ini')
            ->paginated([10, 25, 50]);
    }

    private function putuskan(IzinMengajar $izin, bool $setuju, ?string $catatan): void
    {
        try {
            app(PutuskanIzinMengajar::class)->jalankan(auth()->user(), $izin, $setuju, $catatan);
        } catch (ValidationException $e) {
            Notification::make()->danger()->title((string) collect($e->errors())->flatten()->first())->send();

            return;
        }
        Notification::make()->success()->title($setuju ? 'Izin disetujui' : 'Izin ditolak')->send();
    }
}
