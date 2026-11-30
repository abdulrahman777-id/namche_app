<?php

namespace App\Filament\Resources\Siswas\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Riwayat penempatan kelas (hanya baca). Pemindahan memakai aksi "Pindah kelas" di daftar siswa. */
class RombelRelationManager extends RelationManager
{
    protected static string $relationship = 'rombel';

    protected static ?string $title = 'Riwayat kelas';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                TextColumn::make('kelas.nama')->label('Kelas'),
                TextColumn::make('kelas.tahunAjaran.nama')->label('Tahun ajaran'),
                TextColumn::make('tanggal_mulai')->label('Mulai')->date('d-m-Y'),
                TextColumn::make('tanggal_selesai')->label('Selesai')->date('d-m-Y')->placeholder('Berjalan'),
            ])
            ->defaultSort('tanggal_mulai', 'desc');
    }
}
