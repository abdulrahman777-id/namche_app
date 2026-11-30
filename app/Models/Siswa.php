<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Siswa extends Model
{
    use SoftDeletes;

    protected $table = 'siswa';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'aktif' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<OrangTua, $this> */
    public function orangTua(): HasMany
    {
        return $this->hasMany(OrangTua::class, 'siswa_id');
    }

    /** @return HasMany<Rombel, $this> */
    public function rombel(): HasMany
    {
        return $this->hasMany(Rombel::class, 'siswa_id');
    }

    /**
     * Penempatan berjalan (tanggal_selesai kosong).
     *
     * @return HasOne<Rombel, $this>
     */
    public function rombelAktif(): HasOne
    {
        return $this->hasOne(Rombel::class, 'siswa_id')->whereNull('tanggal_selesai')->latestOfMany('tanggal_mulai');
    }
}
