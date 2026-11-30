<?php

namespace App\Models;

use App\Enums\Peran;
use App\Models\Concerns\MenyinkronkanRolePenugasan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenugasanBk extends Model
{
    use MenyinkronkanRolePenugasan;

    protected $table = 'penugasan_bk';

    protected $guarded = [];

    protected static function peranPenugasan(): Peran
    {
        return Peran::GuruBk;
    }

    /** @return BelongsTo<Kelas, $this> */
    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    /** @return BelongsTo<TahunAjaran, $this> */
    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class, 'tahun_ajaran_id');
    }
}
