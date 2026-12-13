<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $tanggal_mulai
 * @property Carbon|null $tanggal_selesai
 */
class KalenderAkademik extends Model
{
    public const LIBUR = 'libur';

    public const KEGIATAN = 'kegiatan';

    protected $table = 'kalender_akademik';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['tanggal_mulai' => 'date', 'tanggal_selesai' => 'date', 'meniadakan_kbm' => 'boolean'];
    }

    /** @return array<string, string> */
    public static function opsiJenis(): array
    {
        return [self::LIBUR => 'Libur', self::KEGIATAN => 'Kegiatan'];
    }

    /** Libur selalu meniadakan KBM; kegiatan hanya bila ditandai. */
    public function meniadakanKbm(): bool
    {
        return $this->jenis === self::LIBUR || $this->meniadakan_kbm;
    }

    public function akhir(): Carbon
    {
        return ($this->tanggal_selesai ?? $this->tanggal_mulai)->copy();
    }

    /** "13-17 Juli 2026" / "5 Januari 2027" (tanpa bahasa lokal: pakai format numerik d-m-Y). */
    public function rentangTeks(): string
    {
        $mulai = $this->tanggal_mulai->format('d-m-Y');

        return $this->tanggal_selesai !== null && ! $this->tanggal_selesai->isSameDay($this->tanggal_mulai)
            ? $mulai.' s.d. '.$this->tanggal_selesai->format('d-m-Y')
            : $mulai;
    }

    /**
     * Tanggal yang diliburkan. Satu hari: selalu. Rentang: Sabtu/Ahad dilewati agar daftar hari libur tidak penuh akhir pekan.
     *
     * @return list<string> Y-m-d
     */
    public function hariTerdampak(): array
    {
        $mulai = $this->tanggal_mulai->copy()->startOfDay();
        $akhir = $this->akhir()->startOfDay();
        if ($mulai->equalTo($akhir)) {
            return [$mulai->toDateString()];
        }

        $hasil = [];
        for ($t = $mulai; $t->lte($akhir); $t = $t->copy()->addDay()) {
            if (! $t->isWeekend()) {
                $hasil[] = $t->toDateString();
            }
        }

        return $hasil;
    }
}
