<?php

namespace App\Models;

use App\Enums\JenisRuang;
use App\Enums\KondisiRuang;
use Illuminate\Database\Eloquent\Model;

/** Data induk ruangan sekolah (kelas, laboratorium, aula, dll.). Fondasi untuk modul peminjaman ruang kelak. */
class Ruang extends Model
{
    protected $table = 'ruang';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'jenis' => JenisRuang::class,
            'kondisi' => KondisiRuang::class,
            'kapasitas' => 'integer',
            'luas' => 'decimal:2',
            'aktif' => 'boolean',
        ];
    }
}
