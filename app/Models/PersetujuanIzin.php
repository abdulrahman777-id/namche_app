<?php

namespace App\Models;

use App\Enums\PeranPenyetuju;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property PeranPenyetuju $peran_penyetuju
 * @property string $keputusan disetujui | ditolak
 * @property Carbon $waktu
 */
class PersetujuanIzin extends Model
{
    public const DISETUJUI = 'disetujui';

    public const DITOLAK = 'ditolak';

    protected $table = 'persetujuan_izin';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'peran_penyetuju' => PeranPenyetuju::class,
            'waktu' => 'datetime',
        ];
    }

    /** @return BelongsTo<PengajuanIzin, $this> */
    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(PengajuanIzin::class, 'pengajuan_izin_id');
    }

    /** @return BelongsTo<User, $this> */
    public function penyetuju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
