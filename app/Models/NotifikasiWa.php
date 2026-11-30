<?php

namespace App\Models;

use App\Enums\KejadianWa;
use App\Enums\StatusNotifikasi;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property KejadianWa $kejadian
 * @property StatusNotifikasi $status
 * @property Carbon $dijadwalkan_pada
 * @property Carbon|null $terkirim_pada
 * @property int $percobaan
 */
class NotifikasiWa extends Model
{
    protected $table = 'notifikasi_wa';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'kejadian' => KejadianWa::class,
            'status' => StatusNotifikasi::class,
            'dijadwalkan_pada' => 'datetime',
            'terkirim_pada' => 'datetime',
        ];
    }

    /** @return BelongsTo<Siswa, $this> */
    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    /** Nomor tersamar untuk tampilan (hanya 3 digit terakhir). */
    public function targetTersamar(): string
    {
        return substr($this->target, 0, 4).str_repeat('•', max(0, strlen($this->target) - 7)).substr($this->target, -3);
    }
}
