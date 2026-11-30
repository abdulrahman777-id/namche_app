<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $tanggal
 */
class HariLibur extends Model
{
    protected $table = 'hari_libur';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }
}
