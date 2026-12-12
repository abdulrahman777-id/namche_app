<?php

namespace App\Models;

use App\Enums\JenisIzinMengajar;
use App\Enums\StatusIzin;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property JenisIzinMengajar $jenis
 * @property StatusIzin $status
 * @property Carbon $tanggal_mulai
 * @property Carbon $tanggal_selesai
 * @property int|null $jam_dari
 * @property int|null $jam_sampai
 * @property string|null $lampiran
 * @property Carbon|null $diputuskan_pada
 */
class IzinMengajar extends Model
{
    protected $table = 'izin_mengajar';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'jenis' => JenisIzinMengajar::class,
            'status' => StatusIzin::class,
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'diputuskan_pada' => 'datetime',
        ];
    }

    /** @return BelongsTo<Guru, $this> */
    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'guru_id');
    }

    /** @return BelongsTo<User, $this> */
    public function pemutus(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diputuskan_oleh');
    }

    /** Teks tanggal (dan jam) untuk tampilan. */
    public function rentangTampil(): string
    {
        $mulai = $this->tanggal_mulai->format('d-m-Y');
        $teks = $this->tanggal_selesai->isSameDay($this->tanggal_mulai) ? $mulai : $mulai.' s.d. '.$this->tanggal_selesai->format('d-m-Y');

        return $this->jam_dari !== null ? $teks.' · jam ke-'.$this->jam_dari.($this->jam_sampai !== $this->jam_dari ? ' s.d. '.$this->jam_sampai : '') : $teks.' · seharian';
    }
}
