<?php

namespace App\Filament\Resources\Akuns;

use App\Actions\Akun\AturEmailAkun;
use App\Actions\Akun\KelolaPeranJabatan;
use App\Actions\Akun\ResetPasswordAction;
use App\Enums\Izin;
use App\Enums\Peran;
use App\Enums\TipeAkun;
use App\Filament\Clusters\Akun\AkunCluster;
use App\Filament\Resources\Akuns\Pages\ManageAkuns;
use App\Models\User;
use App\Services\Modul\AksesModul;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

/** Akun guru dan staf: peran jabatan (Super Admin, TU, Kepala Sekolah), reset password, reset 2FA. */
class AkunResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $modelLabel = 'akun';

    protected static ?string $pluralModelLabel = 'akun guru dan staf';

    protected static ?string $navigationLabel = 'Data akun';

    protected static ?string $cluster = AkunCluster::class;

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    public static function canAccess(): bool
    {
        return auth()->user()?->can(Izin::KelolaAkun->value) ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function superAdmin(): bool
    {
        return auth()->user()?->hasRole(Peran::SuperAdmin->value) ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('roles')->whereIn('tipe', [TipeAkun::Guru->value, TipeAkun::Karyawan->value]))
            ->columns([
                TextColumn::make('name')->label('Nama')->searchable()->sortable(),
                TextColumn::make('username')->label('Username')->searchable()->copyable(),
                TextColumn::make('email')->label('Email')->searchable()->placeholder('—'),
                TextColumn::make('peran')->label('Peran')->badge()
                    ->state(fn (User $r) => $r->roles->pluck('name')->map(fn (string $nama) => Peran::tryFrom($nama)?->label() ?? $nama)->all()),
                IconColumn::make('dua_langkah')->label('2FA')->boolean()->state(fn (User $r) => $r->punya2fa()),
                TextColumn::make('terakhir_login')->label('Terakhir masuk')->dateTime('d-m-Y H:i')->placeholder('—')->sortable(),
            ])
            ->filters([
                SelectFilter::make('peran')->label('Peran')
                    ->options(collect(Peran::cases())->reject(fn (Peran $p) => in_array($p, [Peran::Siswa, Peran::OrangTua], true))
                        ->mapWithKeys(fn (Peran $p) => [$p->value => $p->label()])->all())
                    ->query(fn (Builder $query, array $data) => $query->when($data['value'] ?? null, fn (Builder $w, string $v) => $w->whereHas('roles', fn (Builder $r) => $r->where('name', $v)))),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('atur_peran')->label('Atur peran jabatan')->icon(Heroicon::OutlinedShieldCheck)
                        ->visible(fn () => self::superAdmin())
                        ->fillForm(fn (User $record) => ['peran' => array_values(array_intersect(array_keys(KelolaPeranJabatan::opsi()), $record->getRoleNames()->all()))])
                        ->schema([
                            CheckboxList::make('peran')->label('Peran jabatan')->options(KelolaPeranJabatan::opsi())
                                ->helperText('Wali kelas, Guru BK, dan Waka diatur lewat menu penugasan. Super Admin dan Admin/TU wajib punya email dan autentikasi dua langkah.'),
                        ])
                        ->action(function (User $record, array $data) {
                            app(KelolaPeranJabatan::class)->atur(auth()->user(), $record, $data['peran'] ?? []);
                            Notification::make()->success()->title('Peran diperbarui')->send();
                        }),
                    Action::make('atur_email')->label('Atur email')->icon(Heroicon::OutlinedEnvelope)
                        ->visible(fn (User $record) => ! $record->hasRole(Peran::SuperAdmin->value) || self::superAdmin())
                        ->fillForm(fn (User $record) => ['email' => $record->email])
                        ->schema([
                            TextInput::make('email')->label('Email')->email()->required()->maxLength(190)
                                ->helperText('Dipakai masuk ke panel desktop (admin atau pemantauan Kepala Sekolah dan Waka), bersama autentikasi dua langkah.'),
                        ])
                        ->action(function (User $record, array $data) {
                            try {
                                app(AturEmailAkun::class)->jalankan(auth()->user(), $record, $data['email']);
                            } catch (ValidationException $e) {
                                Notification::make()->danger()->title(collect($e->errors())->flatten()->first())->send();

                                return;
                            }
                            Notification::make()->success()->title('Email diperbarui')->send();
                        }),
                    Action::make('atur_modul')->label('Atur modul')->icon(Heroicon::OutlinedSquares2x2)
                        ->visible(fn () => (auth()->user()?->can(Izin::KelolaModul->value) ?? false) && app(AksesModul::class)->bisaDitugaskan() !== [])
                        ->fillForm(fn (User $record) => ['modul' => app(AksesModul::class)->ditugaskan($record)])
                        ->schema([
                            CheckboxList::make('modul')->label('Modul yang dipakai')
                                ->options(fn () => array_map(fn ($d) => $d->nama, app(AksesModul::class)->bisaDitugaskan()))
                                ->helperText('Modul bawaan (presensi dan jurnal, BK) otomatis mengikuti peran. Di sini hanya modul yang ditugaskan per akun.'),
                        ])
                        ->action(function (User $record, array $data) {
                            app(AksesModul::class)->atur($record, $data['modul'] ?? []);
                            Notification::make()->success()->title('Modul diperbarui')->send();
                        }),
                    Action::make('reset_password')->label('Reset password')->icon(Heroicon::OutlinedKey)
                        ->requiresConfirmation()->modalDescription('Password baru dibuat acak dan dapat dicetak satu kali di Akun → Password awal. Akun Super Admin, Admin/TU, Kepala Sekolah, dan Waka hanya dapat direset Super Admin.')
                        ->visible(fn (User $record) => app(ResetPasswordAction::class)->boleh(auth()->user(), $record))
                        ->action(function (User $record) {
                            app(ResetPasswordAction::class)->jalankan($record, 'Staf');
                            Notification::make()->success()->title('Password direset. Cetak di Akun → Password awal.')->send();
                        }),
                    Action::make('reset_2fa')->label('Reset 2FA')->icon(Heroicon::OutlinedDevicePhoneMobile)->color('danger')
                        ->visible(fn (User $record) => self::superAdmin() && $record->punya2fa())
                        ->requiresConfirmation()->modalDescription('Pengguna harus menyiapkan aplikasi autentikator lagi saat masuk berikutnya. Gunakan bila ponselnya hilang.')
                        ->action(function (User $record) {
                            app(KelolaPeranJabatan::class)->reset2fa(auth()->user(), $record);
                            Notification::make()->success()->title('Autentikasi dua langkah direset')->send();
                        }),
                ]),
            ])
            ->defaultSort('name');
    }

    public static function getPages(): array
    {
        return ['index' => ManageAkuns::route('/')];
    }
}
