<?php

namespace App\Actions\Bk;

use App\Actions\Audit\CatatAudit;
use App\Enums\StatusKasusBk;
use App\Models\CatatanBk;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;

/** Penulis catatan mengubah status kasus dengan cepat (mis. menandai selesai) tanpa menyunting isi. Isi tidak masuk audit. */
class UbahStatusKasusBk
{
    public function __construct(private CatatAudit $audit) {}

    /** @throws AuthorizationException */
    public function jalankan(User $pengguna, CatatanBk $catatan, StatusKasusBk $status): CatatanBk
    {
        Gate::forUser($pengguna)->authorize('ubah', $catatan);

        $lama = $catatan->status;
        $catatan->update([
            'status' => $status,
            'tanggal_tindak_lanjut' => $status->berjalan() ? $catatan->tanggal_tindak_lanjut : null,
        ]);
        $this->audit->jalankan('bk.catatan.status', $catatan, null, ['siswa_id' => $catatan->siswa_id, 'dari' => $lama->value, 'ke' => $status->value], userId: $pengguna->id);

        return $catatan;
    }
}
