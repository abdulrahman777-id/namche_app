<?php

namespace App\Filament\Resources\Kelas\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Daftar siswa yang sedang ditempatkan di kelas ini (hanya baca). */
class AnggotaKelasRelationManager extends RelationManager
{
    protected static string $relationship = 'rombelAktif';

    protected static ?string $title = 'Siswa di kelas ini';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('siswa'))
            ->columns([
                TextColumn::make('siswa.nama')->label('Nama')->searchable(),
                TextColumn::make('siswa.nisn')->label('NISN'),
                TextColumn::make('siswa.nis')->label('NIS')->placeholder('—'),
                TextColumn::make('tanggal_mulai')->label('Sejak')->date('d-m-Y'),
            ]);
    }
}
