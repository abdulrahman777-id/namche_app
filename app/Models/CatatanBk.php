<?php

namespace App\Models;

use App\Enums\JenisCatatanBk;
use App\Enums\StatusKasusBk;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Catatan bimbingan konseling. Isi bersifat rahasia: hanya Guru BK penulisnya dan Kepala Sekolah yang dapat membacanya.
 *
 * @property JenisCatatanBk $jenis
 * @property StatusKasusBk $status
 * @property Carbon $tanggal
 * @property Carbon|null $tanggal_tindak_lanjut
 * @property int $guru_bk_id
 * @property int $siswa_id
 */
class CatatanBk extends Model
{
    protected $table = 'catatan_bk';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['jenis' => JenisCatatanBk::class, 'status' => StatusKasusBk::class, 'tanggal' => 'date', 'tanggal_tindak_lanjut' => 'date'];
    }

    /** Kasus yang masih berjalan dan tanggal tindak lanjutnya sudah tiba atau lewat. */
    public function jatuhTempo(): bool
    {
        return $this->status->berjalan() && $this->tanggal_tindak_lanjut !== null && $this->tanggal_tindak_lanjut->lte(now()->startOfDay());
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
