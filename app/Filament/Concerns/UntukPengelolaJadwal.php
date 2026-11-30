<?php

namespace App\Filament\Concerns;

use App\Enums\Izin;

/** Resource jadwal dan piket hanya untuk hak kelola-jadwal-piket (Super Admin, Admin/TU). */
trait UntukPengelolaJadwal
{
    public static function canAccess(): bool
    {
        return auth()->user()?->can(Izin::KelolaJadwalPiket->value) ?? false;
    }

    public static function getNavigationGroup(): ?string
    {
        return 'Jadwal';
    }
}
