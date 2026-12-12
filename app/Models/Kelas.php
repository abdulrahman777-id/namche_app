<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Kelas extends Model
{
    use SoftDeletes;

    protected $table = 'kelas';

    protected $guarded = [];

    /** @return BelongsTo<TahunAjaran, $this> */
    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class, 'tahun_ajaran_id');
    }

    /** @return HasMany<WaliKelas, $this> */
    public function waliKelas(): HasMany
    {
        return $this->hasMany(WaliKelas::class, 'kelas_id');
    }

    /** @return HasMany<Rombel, $this> */
    public function rombel(): HasMany
    {
        return $this->hasMany(Rombel::class, 'kelas_id');
    }

    /**
     * Siswa yang sedang ditempatkan di kelas ini.
     *
     * @return HasMany<Rombel, $this>
     */
    public function rombelAktif(): HasMany
    {
        return $this->hasMany(Rombel::class, 'kelas_id')->whereNull('tanggal_selesai');
    }

    /** Tingkat dari nama rombel Dapodik, mis. "X E-1" -> 10, "XI F-3" -> 11, "XII F-8" -> 12. */
    public static function tingkatDariNama(string $nama): ?int
    {
        if (preg_match('/^\s*(XII|XI|X)\b/i', $nama, $m)) {
            return ['X' => 10, 'XI' => 11, 'XII' => 12][strtoupper($m[1])];
        }

        return null;
    }
}
