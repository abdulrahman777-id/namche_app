<?php

namespace App\Models;

use App\Enums\SasaranPengumuman;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property SasaranPengumuman $sasaran
 * @property int|null $tingkat
 * @property int|null $kelas_id
 * @property bool $kirim_wa
 * @property int $wa_diantre
 * @property Carbon $created_at
 */
class Pengumuman extends Model
{
    protected $table = 'pengumuman';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['sasaran' => SasaranPengumuman::class, 'kirim_wa' => 'boolean'];
    }

    /** @return BelongsTo<User, $this> */
    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    /** @return BelongsTo<Kelas, $this> */
    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    /** Teks sasaran untuk tampilan, mis. "Angkatan X" atau "Kelas X E-1". */
    public function labelSasaran(): string
    {
        return match ($this->sasaran) {
            SasaranPengumuman::Semua => 'Semua',
            SasaranPengumuman::Angkatan => 'Angkatan '.(['10' => 'X', '11' => 'XI', '12' => 'XII'][(string) $this->tingkat] ?? $this->tingkat),
            SasaranPengumuman::Kelas => 'Kelas '.($this->kelas->nama ?? '-'),
        };
    }
}
