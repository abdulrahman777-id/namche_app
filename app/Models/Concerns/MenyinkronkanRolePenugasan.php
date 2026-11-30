<?php

namespace App\Models\Concerns;

use App\Enums\Peran;
use App\Models\Guru;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Penugasan (wali kelas, BK, waka) memberi role jabatan kepada akun guru; role dicabut bila
 * guru tidak lagi memegang penugasan jenis itu pada tahun ajaran mana pun.
 *
 * @property int $guru_id
 */
trait MenyinkronkanRolePenugasan
{
    abstract protected static function peranPenugasan(): Peran;

    public static function bootMenyinkronkanRolePenugasan(): void
    {
        static::created(function (self $penugasan) {
            $penugasan->guru?->user?->assignRole(static::peranPenugasan()->value);
        });

        static::deleted(function (self $penugasan) {
            $masihAda = static::query()->where('guru_id', $penugasan->guru_id)->exists();
            if (! $masihAda) {
                $penugasan->guru?->user?->removeRole(static::peranPenugasan()->value);
            }
        });
    }

    /** @return BelongsTo<Guru, $this> */
    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'guru_id');
    }
}
