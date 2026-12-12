<?php

namespace App\Filament\Resources\Karyawans;

use App\Filament\Clusters\Pengguna\PenggunaCluster;
use App\Filament\Concerns\UntukPengelolaDataInduk;
use App\Filament\Resources\Karyawans\Pages\ManageKaryawans;
use App\Models\Karyawan;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class KaryawanResource extends Resource
{
    use UntukPengelolaDataInduk;

    protected static ?string $model = Karyawan::class;

    protected static ?string $modelLabel = 'karyawan';

    protected static ?string $pluralModelLabel = 'karyawan';

    protected static ?string $navigationLabel = 'Karyawan';

    protected static ?int $navigationSort = 3;

    protected static ?string $cluster = PenggunaCluster::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nama')->label('Nama')->required()->maxLength(255),
                TextInput::make('nik')->label('NIK')->length(16)->regex('/^\d{16}$/')->unique(ignoreRecord: true)
                    ->validationMessages(['regex' => 'NIK harus 16 digit angka.'])->helperText('16 digit; dipakai sebagai kunci impor dan username akun.'),
                Select::make('jk')->label('Jenis kelamin')->options(['L' => 'Laki-laki', 'P' => 'Perempuan'])->native(false),
                TextInput::make('jabatan')->label('Jabatan')->maxLength(255)->datalist(Karyawan::JABATAN),
                TextInput::make('status_kepegawaian')->label('Status kepegawaian')->maxLength(30)->datalist(Karyawan::STATUS_KEPEGAWAIAN),
                DatePicker::make('tmt_sekolah')->label('TMT di sekolah ini')->displayFormat('d-m-Y')->helperText('Tanggal mulai bertugas di sekolah ini.'),
                TextInput::make('kontak')->label('No. WhatsApp/HP')->maxLength(255),
                TextInput::make('email')->label('Email')->email()->maxLength(255),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nama')->label('Nama')->searchable()->sortable(),
                TextColumn::make('nik')->label('NIK')->searchable()->placeholder('—')->toggleable(),
                TextColumn::make('jabatan')->label('Jabatan')->searchable(),
                TextColumn::make('status_kepegawaian')->label('Status')->placeholder('—')->toggleable(),
                TextColumn::make('tmt_sekolah')->label('TMT di sekolah')->date('d-m-Y')->placeholder('—')->toggleable(),
                TextColumn::make('kontak')->label('No. WhatsApp/HP')->placeholder('—'),
            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
                ForceDeleteAction::make(),
                RestoreAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageKaryawans::route('/'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
