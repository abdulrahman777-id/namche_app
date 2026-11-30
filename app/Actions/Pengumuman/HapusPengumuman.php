<?php

namespace App\Actions\Pengumuman;

use App\Actions\Audit\CatatAudit;
use App\Enums\Izin;
use App\Enums\Peran;
use App\Models\Pengumuman;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

/** Pengumuman dihapus oleh pembuatnya atau Super Admin. Pesan WhatsApp yang sudah diantrekan tidak ditarik. */
class HapusPengumuman
{
    public function __construct(private CatatAudit $audit) {}

    /** @throws AuthorizationException */
    public function jalankan(User $pengguna, Pengumuman $pengumuman): void
    {
        $berhak = $pengguna->can(Izin::KelolaPengumuman->value)
            && ((int) $pengumuman->dibuat_oleh === $pengguna->id || $pengguna->hasRole(Peran::SuperAdmin->value));
        if (! $berhak) {
            throw new AuthorizationException('Anda tidak berhak menghapus pengumuman ini.');
        }

        $this->audit->jalankan('pengumuman.hapus', $pengumuman, ['judul' => $pengumuman->judul, 'sasaran' => $pengumuman->labelSasaran()], userId: $pengguna->id);
        $pengumuman->delete();
    }
}
