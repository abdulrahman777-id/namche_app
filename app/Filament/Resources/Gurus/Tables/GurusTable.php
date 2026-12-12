<?php

namespace App\Filament\Resources\Gurus\Tables;

use App\Actions\Akun\ResetPasswordAction;
use App\Enums\Izin;
use App\Models\Guru;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class GurusTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nama')->label('Nama')->searchable()->sortable(),
                TextColumn::make('nik')->label('NIK')->searchable(),
                TextColumn::make('nip')->label('NIP')->searchable()->toggleable(),
                TextColumn::make('status_kepegawaian')->label('Status')->badge()->sortable(),
                TextColumn::make('tmt_sekolah')->label('TMT di sekolah')->date('d-m-Y')->placeholder('—')->sortable()->toggleable(),
                TextColumn::make('tugas_tambahan')->label('Tugas tambahan')->wrap()->toggleable(),
                IconColumn::make('user_id')->label('Akun')->boolean()
                    ->state(fn (Guru $record) => $record->user_id !== null),
            ])
            ->filters([
                SelectFilter::make('status_kepegawaian')->label('Status kepegawaian')
                    ->options(fn () => Guru::query()->whereNotNull('status_kepegawaian')->distinct()
                        ->orderBy('status_kepegawaian')->pluck('status_kepegawaian', 'status_kepegawaian')->all()),
                SelectFilter::make('tugas_tambahan')->label('Tugas tambahan')
                    ->options(fn () => Guru::query()->whereNotNull('tugas_tambahan')->distinct()
                        ->orderBy('tugas_tambahan')->pluck('tugas_tambahan', 'tugas_tambahan')->all()),
                SelectFilter::make('akun')->label('Akun login')
                    ->options(['ada' => 'Sudah punya akun', 'belum' => 'Belum punya akun'])
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                        'ada' => $query->whereNotNull('user_id'),
                        'belum' => $query->whereNull('user_id'),
                        default => $query,
                    }),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                ActionGroup::make([
                    Action::make('reset_password')
                        ->label('Reset password')
                        ->icon(Heroicon::OutlinedKey)
                        ->requiresConfirmation()
                        ->modalDescription('Password baru dibuat acak dan dapat dicetak satu kali di Akun → Password awal.')
                        ->visible(fn (Guru $record) => $record->user_id !== null && (auth()->user()?->can(Izin::KelolaAkun->value) ?? false) && ($record->user === null || app(ResetPasswordAction::class)->boleh(auth()->user(), $record->user)))
                        ->action(function (Guru $record) {
                            if ($record->user) {
                                app(ResetPasswordAction::class)->jalankan($record->user, 'Guru');
                                Notification::make()->title('Password direset. Cetak di Akun → Password awal.')->success()->send();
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
