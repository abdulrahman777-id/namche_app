<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JurnalMengajar extends Model
{
    protected $table = 'jurnal_mengajar';

    protected $guarded = [];

    /** @return BelongsTo<SesiPembelajaran, $this> */
    public function sesi(): BelongsTo
    {
        return $this->belongsTo(SesiPembelajaran::class, 'sesi_id');
    }
}
