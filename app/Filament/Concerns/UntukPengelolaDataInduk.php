<?php

namespace App\Filament\Concerns;

use App\Enums\Izin;

/** Resource data induk hanya untuk pengguna dengan hak kelola-data-induk (Super Admin, Admin/TU). */
trait UntukPengelolaDataInduk
{
    public static function canAccess(): bool
    {
        return auth()->user()?->can(Izin::KelolaDataInduk->value) ?? false;
    }

    /** Resource di dalam cluster (mis. Pengguna) tampil sebagai tab cluster, bukan di grup sidebar. */
    public static function getNavigationGroup(): ?string
    {
        return static::getCluster() === null ? 'Data Induk' : null;
    }
}
