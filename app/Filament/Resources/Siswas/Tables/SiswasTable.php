<?php

namespace App\Filament\Resources\Siswas\Tables;

use App\Actions\Akun\ResetPasswordAction;
use App\Actions\Siswa\PindahkanSiswa;
use App\Enums\Izin;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SiswasTable
{
    /** @return array<int, string> kelas pada tahun ajaran aktif */
    public static function opsiKelas(): array
    {
        return Kelas::query()
            ->where('tahun_ajaran_id', TahunAjaran::aktif()?->id)
            ->orderBy('nama')
            ->pluck('nama', 'id')
            ->all();
    }

    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('rombelAktif.kelas'))
            ->columns([
                TextColumn::make('nama')->label('Nama')->searchable()->sortable(),
                TextColumn::make('nisn')->label('NISN')->searchable(),
                TextColumn::make('nis')->label('NIS')->searchable()->placeholder('— belum ada —'),
                TextColumn::make('rombelAktif.kelas.nama')->label('Kelas')->placeholder('—'),
                IconColumn::make('aktif')->label('Aktif')->boolean(),
            ])
            ->filters([
                SelectFilter::make('kelas')->label('Kelas')
                    ->options(fn () => self::opsiKelas())
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null)
                        ? $query->whereHas('rombel', fn (Builder $q) => $q->whereNull('tanggal_selesai')->where('kelas_id', $data['value']))
                        : $query),
                SelectFilter::make('tanpa_nis')->label('NIS')
                    ->options(['kosong' => 'Belum ada NIS'])
                    ->query(fn (Builder $query, array $data) => ($data['value'] ?? null) === 'kosong'
                        ? $query->whereNull('nis')
                        : $query),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                ActionGroup::make([
                    Action::make('pindah_kelas')
                        ->label('Pindah kelas')
                        ->icon(Heroicon::OutlinedArrowsRightLeft)
                        ->schema([
                            Select::make('kelas_id')->label('Kelas tujuan')->options(fn () => self::opsiKelas())->required()->searchable(),
                            Textarea::make('alasan')->label('Alasan')->maxLength(500),
                        ])
                        ->action(function (Siswa $record, array $data) {
                            app(PindahkanSiswa::class)->jalankan($record, Kelas::query()->findOrFail($data['kelas_id']), $data['alasan'] ?? null);
                            Notification::make()->title('Siswa dipindahkan. Riwayat penempatan tersimpan.')->success()->send();
                        }),
                    Action::make('reset_password_siswa')
                        ->label('Reset password siswa')
                        ->icon(Heroicon::OutlinedKey)
                        ->requiresConfirmation()
                        ->visible(fn (Siswa $record) => $record->user_id !== null && (auth()->user()?->can(Izin::KelolaAkun->value) ?? false))
                        ->action(function (Siswa $record) {
                            if ($record->user) {
                                app(ResetPasswordAction::class)->jalankan($record->user, $record->rombelAktif?->kelas->nama ?? 'Siswa');
                                Notification::make()->title('Password siswa direset. Cetak di Akun → Password awal.')->success()->send();
                            }
                        }),
                    Action::make('reset_password_ortu')
                        ->label('Reset password orang tua')
                        ->icon(Heroicon::OutlinedKey)
                        ->requiresConfirmation()
                        ->visible(fn (Siswa $record) => $record->orangTua()->whereNotNull('user_id')->exists() && (auth()->user()?->can(Izin::KelolaAkun->value) ?? false))
                        ->action(function (Siswa $record) {
                            $akun = $record->orangTua()->whereNotNull('user_id')->first()?->user;
                            if ($akun) {
                                app(ResetPasswordAction::class)->jalankan($akun, $record->rombelAktif?->kelas->nama ?? 'Orang Tua');
                                Notification::make()->title('Password orang tua direset. Cetak di Akun → Password awal.')->success()->send();
                            }
                        }),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ])
            ->defaultSort('nama');
    }
}
