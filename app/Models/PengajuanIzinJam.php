<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $status menunggu | disetujui | ditolak
 */
class PengajuanIzinJam extends Model
{
    public const MENUNGGU = 'menunggu';

    public const DISETUJUI = 'disetujui';

    public const DITOLAK = 'ditolak';

    protected $table = 'pengajuan_izin_jam';

    protected $guarded = [];

    /** @return BelongsTo<PengajuanIzin, $this> */
    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(PengajuanIzin::class, 'pengajuan_izin_id');
    }

    /** @return BelongsTo<JadwalPelajaran, $this> */
    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(JadwalPelajaran::class, 'jadwal_pelajaran_id');
    }

    /** @return BelongsTo<SesiPembelajaran, $this> */
    public function sesi(): BelongsTo
    {
        return $this->belongsTo(SesiPembelajaran::class, 'sesi_id');
    }

    /** @return BelongsTo<JamPelajaran, $this> */
    public function jamPelajaran(): BelongsTo
    {
        return $this->belongsTo(JamPelajaran::class, 'jam_pelajaran_id');
    }

    /** @return BelongsTo<Guru, $this> */
    public function guruPengajar(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'guru_pengajar_id');
    }

    /** @return HasMany<PersetujuanIzin, $this> */
    public function persetujuan(): HasMany
    {
        return $this->hasMany(PersetujuanIzin::class, 'pengajuan_izin_jam_id');
    }
}
