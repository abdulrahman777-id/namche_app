<?php

namespace App\Models;

use App\Enums\Hari;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JadwalPelajaran extends Model
{
    protected $table = 'jadwal_pelajaran';

    protected $guarded = [];

    protected static function booted(): void
    {
        // Mengganti guru pada jadwal juga mengganti guru aktual pada sesi mendatang yang belum diisi
        // dan belum diganti secara khusus; sesi yang sudah berjalan tetap memakai guru yang mengajar.
        static::updated(function (self $jadwal) {
            if ($jadwal->wasChanged('guru_id')) {
                SesiPembelajaran::query()
                    ->where('jadwal_pelajaran_id', $jadwal->id)
                    ->whereDate('tanggal', '>=', now()->toDateString())
                    ->where('status', SesiPembelajaran::BELUM)
                    ->where('guru_id_aktual', $jadwal->getOriginal('guru_id'))
                    ->update(['guru_id_aktual' => $jadwal->guru_id]);
            }
        });
    }

    protected function casts(): array
    {
        return ['hari' => 'integer'];
    }

    public function namaHari(): string
    {
        return Hari::tryFrom((int) $this->hari)?->label() ?? '?';
    }

    /** @return BelongsTo<Kelas, $this> */
    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    /** @return BelongsTo<MataPelajaran, $this> */
    public function mataPelajaran(): BelongsTo
    {
        return $this->belongsTo(MataPelajaran::class, 'mata_pelajaran_id');
    }

    /** @return BelongsTo<Guru, $this> */
    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'guru_id');
    }

    /** @return BelongsTo<JamPelajaran, $this> */
    public function jamPelajaran(): BelongsTo
    {
        return $this->belongsTo(JamPelajaran::class, 'jam_pelajaran_id');
    }
}
