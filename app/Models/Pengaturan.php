<?php

namespace App\Models;

use App\Services\PengaturanSekolah;
use Illuminate\Database\Eloquent\Model;

class Pengaturan extends Model
{
    protected $table = 'pengaturan';

    protected $guarded = [];

    protected static function booted(): void
    {
        $lupakan = fn () => app(PengaturanSekolah::class)->lupakan();
        static::saved($lupakan);
        static::deleted($lupakan);
    }
}
