<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Karyawan extends Model
{
    use SoftDeletes;

    protected $table = 'karyawan';

    protected $guarded = [];

    /** Jabatan yang umum (saran pada formulir dan daftar pilihan template). */
    public const JABATAN = ['Tata Usaha', 'Pustakawan', 'Laboran', 'Penjaga sekolah', 'Satpam', 'Petugas kebersihan', 'Sopir', 'Lainnya'];

    public const STATUS_KEPEGAWAIAN = ['PNS', 'PPPK', 'PTT', 'Lainnya'];

    protected function casts(): array
    {
        return ['tmt_sekolah' => 'date'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
