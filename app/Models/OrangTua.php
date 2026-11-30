<?php

namespace App\Models;

use App\Enums\Hubungan;
use App\Services\Fonnte\NomorWa;
use App\Services\Fonnte\PengaturanFonnte;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property Hubungan $hubungan
 * @property Carbon|null $no_wa_terverifikasi_pada
 */
class OrangTua extends Model
{
    protected $table = 'orang_tua';

    protected $guarded = [];

    protected static function booted(): void
    {
        // Nomor disimpan dalam format internasional (62…); mengganti nomor membatalkan verifikasi
        // kecuali penyimpan sekaligus menetapkan status verifikasinya (verifikasi kode atau admin).
        static::saving(function (self $orangTua) {
            if (! $orangTua->isDirty('no_wa')) {
                return;
            }

            $nomor = trim((string) $orangTua->no_wa);
            $orangTua->no_wa = $nomor === '' ? null : (NomorWa::normalisasi($nomor, app(PengaturanFonnte::class)->kodeNegara()) ?? $nomor);

            if (! $orangTua->isDirty('no_wa_terverifikasi_pada')) {
                $orangTua->no_wa_terverifikasi_pada = null;
            }
        });
    }

    protected function casts(): array
    {
        return [
            'hubungan' => Hubungan::class,
            'no_wa_terverifikasi_pada' => 'datetime',
        ];
    }

    /** @return BelongsTo<Siswa, $this> */
    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
