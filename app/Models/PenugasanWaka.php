<?php

namespace App\Models;

use App\Enums\Peran;
use App\Models\Concerns\MenyinkronkanRolePenugasan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenugasanWaka extends Model
{
    use MenyinkronkanRolePenugasan;

    protected $table = 'penugasan_waka';

    protected $guarded = [];

    protected static function peranPenugasan(): Peran
    {
        return Peran::Waka;
    }

    /** @return BelongsTo<BidangWaka, $this> */
    public function bidang(): BelongsTo
    {
        return $this->belongsTo(BidangWaka::class, 'bidang_id');
    }

    /** @return BelongsTo<TahunAjaran, $this> */
    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class, 'tahun_ajaran_id');
    }
}
