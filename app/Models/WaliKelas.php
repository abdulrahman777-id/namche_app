<?php

namespace App\Models;

use App\Enums\Peran;
use App\Models\Concerns\MenyinkronkanRolePenugasan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WaliKelas extends Model
{
    use MenyinkronkanRolePenugasan;

    protected $table = 'wali_kelas';

    protected $guarded = [];

    protected static function peranPenugasan(): Peran
    {
        return Peran::WaliKelas;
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
