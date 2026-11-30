<?php

namespace App\Filament\Resources\Kelas\Schemas;

use App\Models\TahunAjaran;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

class KelasForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Select::make('tahun_ajaran_id')->label('Tahun ajaran')
                    ->relationship('tahunAjaran', 'nama')
                    ->default(fn () => TahunAjaran::aktif()?->id)
                    ->required()->live(),
                Select::make('tingkat')->label('Tingkat')->required()
                    ->options([10 => 'X', 11 => 'XI', 12 => 'XII']),
                TextInput::make('nama')->label('Nama kelas (rombel)')->required()->maxLength(255)
                    ->helperText('Contoh: X E-1, XI F-3, XII F-8.')
                    ->unique(
                        ignoreRecord: true,
                        modifyRuleUsing: fn (Unique $rule, Get $get) => $rule->where('tahun_ajaran_id', $get('tahun_ajaran_id')),
                    ),
                TextInput::make('kode_asc')->label('Kode aSc')->maxLength(50)
                    ->helperText('Disiapkan untuk impor aSc Timetables kelak.'),
            ]);
    }
}
