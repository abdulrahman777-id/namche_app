<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $kedaluwarsa_pada
 * @property int $salah
 */
class VerifikasiWa extends Model
{
    protected $table = 'verifikasi_wa';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['kedaluwarsa_pada' => 'datetime'];
    }
}
