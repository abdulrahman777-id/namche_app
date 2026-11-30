<?php

namespace App\Actions\Bk;

use App\Actions\Audit\CatatAudit;
use App\Models\CatatanBk;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;

class HapusCatatanBk
{
    public function __construct(private CatatAudit $audit) {}

    /** @throws AuthorizationException */
    public function jalankan(User $pengguna, CatatanBk $catatan): void
    {
        Gate::forUser($pengguna)->authorize('ubah', $catatan);

        $this->audit->jalankan('bk.catatan.hapus', $catatan, ['siswa_id' => $catatan->siswa_id, 'jenis' => $catatan->jenis->value], userId: $pengguna->id);
        $catatan->delete();
    }
}
