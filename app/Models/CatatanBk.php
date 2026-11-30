<?php

namespace App\Models;

use App\Enums\JenisCatatanBk;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Catatan bimbingan konseling. Isi bersifat rahasia: hanya Guru BK penulisnya dan Kepala Sekolah yang dapat membacanya.
 *
 * @property JenisCatatanBk $jenis
 * @property Carbon $tanggal
 * @property int $guru_bk_id
 * @property int $siswa_id
 */
class CatatanBk extends Model
{
    protected $table = 'catatan_bk';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['jenis' => JenisCatatanBk::class, 'tanggal' => 'date'];
    }

    /** @return BelongsTo<Siswa, $this> */
    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    /** @return BelongsTo<Guru, $this> */
    public function guruBk(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'guru_bk_id');
    }
}
