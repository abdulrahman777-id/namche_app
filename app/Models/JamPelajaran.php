<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $jam_mulai HH:MM:SS
 * @property string $jam_selesai HH:MM:SS
 */
class JamPelajaran extends Model
{
    public const PELAJARAN = 'pelajaran';

    public const ISTIRAHAT = 'istirahat';

    protected $table = 'jam_pelajaran';

    protected $guarded = [];

    /** Simpan selalu sebagai HH:MM:SS agar perbandingan waktu konsisten di semua basis data. */
    protected function jamMulai(): Attribute
    {
        return Attribute::set(fn (?string $nilai) => self::normalJam($nilai));
    }

    protected function jamSelesai(): Attribute
    {
        return Attribute::set(fn (?string $nilai) => self::normalJam($nilai));
    }

    private static function normalJam(?string $nilai): ?string
    {
        if ($nilai === null || $nilai === '') {
            return null;
        }

        return strlen($nilai) === 5 ? $nilai.':00' : $nilai;
    }

    /** @return HasMany<JadwalPelajaran, $this> */
    public function jadwal(): HasMany
    {
        return $this->hasMany(JadwalPelajaran::class, 'jam_pelajaran_id');
    }

    /**
     * @param  Builder<JamPelajaran>  $query
     * @return Builder<JamPelajaran>
     */
    public function scopePelajaran(Builder $query): Builder
    {
        return $query->where('jenis', self::PELAJARAN);
    }

    /** Jam mulai/selesai tanpa detik, mis. "07:00". */
    public function mulai(): string
    {
        return substr((string) $this->jam_mulai, 0, 5);
    }

    public function selesai(): string
    {
        return substr((string) $this->jam_selesai, 0, 5);
    }

    public function namaTampil(): string
    {
        return ($this->jenis === self::ISTIRAHAT ? ($this->label ?: 'Istirahat') : 'Jam ke-'.$this->urutan)
            .' ('.$this->mulai().'–'.$this->selesai().')';
    }
}
