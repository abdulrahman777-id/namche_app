<?php

namespace App\Filament\Resources\Kelas\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class KelasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('rombelAktif'))
            ->columns([
                TextColumn::make('nama')->label('Kelas')->searchable()->sortable(),
                TextColumn::make('tingkat')->label('Tingkat')->sortable(),
                TextColumn::make('tahunAjaran.nama')->label('Tahun ajaran')->sortable(),
                TextColumn::make('rombel_aktif_count')->label('Jumlah siswa')->sortable(),
            ])
            ->filters([
                SelectFilter::make('tahun_ajaran_id')->label('Tahun ajaran')->relationship('tahunAjaran', 'nama'),
                SelectFilter::make('tingkat')->options([10 => 'X', 11 => 'XI', 12 => 'XII']),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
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
