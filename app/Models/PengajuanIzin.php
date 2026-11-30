<?php

namespace App\Models;

use App\Enums\JenisIzin;
use App\Enums\StatusIzin;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property JenisIzin $jenis
 * @property StatusIzin $status
 * @property Carbon $tanggal_mulai
 * @property Carbon $tanggal_selesai
 * @property Carbon|null $diputuskan_pada
 */
class PengajuanIzin extends Model
{
    protected $table = 'pengajuan_izin';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'jenis' => JenisIzin::class,
            'status' => StatusIzin::class,
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'diputuskan_pada' => 'datetime',
        ];
    }

    /** @return BelongsTo<Siswa, $this> */
    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    /** @return BelongsTo<User, $this> */
    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diajukan_oleh');
    }

    /** @return HasMany<PengajuanIzinJam, $this> */
    public function jam(): HasMany
    {
        return $this->hasMany(PengajuanIzinJam::class, 'pengajuan_izin_id');
    }

    /** @return HasMany<PersetujuanIzin, $this> */
    public function persetujuan(): HasMany
    {
        return $this->hasMany(PersetujuanIzin::class, 'pengajuan_izin_id');
    }

    public function tanggalTampil(): string
    {
        $mulai = $this->tanggal_mulai->format('d-m-Y');

        return $this->tanggal_mulai->equalTo($this->tanggal_selesai) ? $mulai : $mulai.' s.d. '.$this->tanggal_selesai->format('d-m-Y');
    }
}
