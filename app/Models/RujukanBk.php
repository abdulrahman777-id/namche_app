<?php

namespace App\Models;

use App\Enums\JenisCatatanBk;
use App\Enums\StatusRujukanBk;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Rujukan siswa ke Guru BK oleh wali kelas atau guru pengajar. Alasan hanya terbaca pengirim dan Guru BK kelas itu.
 *
 * @property StatusRujukanBk $status
 * @property JenisCatatanBk $jenis
 * @property Carbon|null $diputuskan_pada
 * @property int $siswa_id
 * @property int $kelas_id
 * @property int $pengirim_guru_id
 */
class RujukanBk extends Model
{
    protected $table = 'rujukan_bk';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['jenis' => JenisCatatanBk::class, 'status' => StatusRujukanBk::class, 'diputuskan_pada' => 'datetime'];
    }

    /** @return BelongsTo<Siswa, $this> */
    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    /** @return BelongsTo<Kelas, $this> */
    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    /** @return BelongsTo<Guru, $this> */
    public function pengirim(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'pengirim_guru_id');
    }

    /** @return BelongsTo<CatatanBk, $this> */
    public function catatan(): BelongsTo
    {
        return $this->belongsTo(CatatanBk::class, 'catatan_bk_id');
    }
}
