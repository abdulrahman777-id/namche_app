<?php

namespace App\Models;

use App\Enums\Hari;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $jam_mulai HH:MM:SS
 * @property string $jam_selesai HH:MM:SS
 * @property int $hari_mulai 1 = Senin ... 7 = Minggu
 * @property int $hari_selesai
 */
class JamPelajaran extends Model
{
    public const PELAJARAN = 'pelajaran';

    public const ISTIRAHAT = 'istirahat';

    /** Kegiatan di luar pelajaran (mis. tadarus, senam, semutlis): tidak dapat dijadwalkan. */
    public const KEGIATAN = 'kegiatan';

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

    /**
     * Jam yang berlaku pada hari tertentu (1 = Senin ... 7 = Minggu).
     *
     * @param  Builder<JamPelajaran>  $query
     * @return Builder<JamPelajaran>
     */
    public function scopeUntukHari(Builder $query, int $hari): Builder
    {
        return $query->where('hari_mulai', '<=', $hari)->where('hari_selesai', '>=', $hari);
    }

    public function berlakuPada(int $hari): bool
    {
        return (int) ($this->hari_mulai ?? 1) <= $hari && (int) ($this->hari_selesai ?? 7) >= $hari;
    }

    /** "Setiap hari", "Jumat", atau "Senin–Kamis". */
    public static function teksHari(int $mulai, int $selesai): string
    {
        if ($mulai <= 1 && $selesai >= 7) {
            return 'Setiap hari';
        }
        $a = Hari::tryFrom($mulai)?->label() ?? (string) $mulai;
        $b = Hari::tryFrom($selesai)?->label() ?? (string) $selesai;

        return $mulai === $selesai ? $a : $a.'–'.$b;
    }

    public function hariTeks(): string
    {
        return self::teksHari((int) ($this->hari_mulai ?? 1), (int) ($this->hari_selesai ?? 7));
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
        $nama = match ($this->jenis) {
            self::ISTIRAHAT => $this->label ?: 'Istirahat',
            self::KEGIATAN => $this->label ?: 'Kegiatan',
            default => 'Jam ke-'.$this->urutan,
        };

        return $nama.' ('.$this->mulai().'–'.$this->selesai().')';
    }
}
