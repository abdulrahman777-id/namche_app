<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Guru extends Model
{
    use SoftDeletes;

    protected $table = 'guru';

    protected $guarded = [];

    /** Status kepegawaian umum (saran pada formulir dan pilihan template; nilai lain dari Dapodik tetap diterima). */
    public const STATUS_KEPEGAWAIAN = ['PNS', 'PPPK', 'GTT/PTT Provinsi', 'GTT/PTT Kab/Kota', 'Guru Honor Sekolah', 'Tenaga Honor Sekolah', 'Lainnya'];

    public const JENIS_PTK = ['Guru Mapel', 'Guru BK', 'Guru Kelas', 'Guru Pendamping Khusus', 'Kepala Sekolah', 'Tenaga Administrasi Sekolah', 'Lainnya'];

    protected function casts(): array
    {
        return ['tanggal_lahir' => 'date', 'tmt_sekolah' => 'date'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Mata pelajaran yang dapat diampu guru ini (boleh lebih dari satu).
     *
     * @return BelongsToMany<MataPelajaran, $this>
     */
    public function mataPelajaran(): BelongsToMany
    {
        return $this->belongsToMany(MataPelajaran::class, 'guru_mata_pelajaran', 'guru_id', 'mata_pelajaran_id')->withTimestamps();
    }

    /** @return HasMany<GuruMengajar, $this> */
    public function mengajar(): HasMany
    {
        return $this->hasMany(GuruMengajar::class, 'guru_id');
    }
}
