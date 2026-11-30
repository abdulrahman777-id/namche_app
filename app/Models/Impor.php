<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Impor extends Model
{
    protected $table = 'impor';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'ringkasan' => 'array',
            'masalah' => 'array',
            'diterapkan_pada' => 'datetime',
        ];
    }
}
