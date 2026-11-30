<?php

namespace App\Models;

use App\Enums\StatusPresensi;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property StatusPresensi $status
 */
class Presensi extends Model
{
    protected $table = 'presensi';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['status' => StatusPresensi::class];
    }

    /** @return BelongsTo<SesiPembelajaran, $this> */
    public function sesi(): BelongsTo
    {
        return $this->belongsTo(SesiPembelajaran::class, 'sesi_id');
    }

    /** @return BelongsTo<Siswa, $this> */
    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }
}
