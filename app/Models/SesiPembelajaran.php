<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * Satu pertemuan pelajaran pada satu tanggal (FR-09). Presensi dan jurnal menempel pada sesi.
 *
 * @property string $status belum | terisi | selesai
 * @property Carbon $tanggal
 * @property Carbon|null $diisi_pada
 * @property Carbon|null $ditutup_pada
 */
class SesiPembelajaran extends Model
{
    public const BELUM = 'belum';

    public const TERISI = 'terisi';

    public const SELESAI = 'selesai';

    protected $table = 'sesi_pembelajaran';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'diisi_pada' => 'datetime',
            'ditutup_pada' => 'datetime',
        ];
    }

    /** @return BelongsTo<JadwalPelajaran, $this> */
    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(JadwalPelajaran::class, 'jadwal_pelajaran_id');
    }

    /** @return BelongsTo<Kelas, $this> */
    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    /** @return BelongsTo<Guru, $this> */
    public function guruAktual(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'guru_id_aktual');
    }

    /** @return HasMany<Presensi, $this> */
    public function presensi(): HasMany
    {
        return $this->hasMany(Presensi::class, 'sesi_id');
    }

    /** @return HasOne<JurnalMengajar, $this> */
    public function jurnal(): HasOne
    {
        return $this->hasOne(JurnalMengajar::class, 'sesi_id');
    }

    /** Guru aktual berbeda dari guru terjadwal. */
    public function adaGuruPengganti(): bool
    {
        return $this->guru_id_aktual !== $this->jadwal->guru_id;
    }
}
