<?php

namespace App\Filament\Clusters\Akun;

use BackedEnum;
use Filament\Clusters\Cluster;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Support\Icons\Heroicon;

/** Menu Akun di grup Pengaturan: tab Data akun (akun dan peran) dan Password awal (cetak sekali). */
class AkunCluster extends Cluster
{
    protected static ?string $navigationLabel = 'Akun';

    protected static ?string $title = 'Akun';

    protected static ?string $clusterBreadcrumb = 'Akun';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserCircle;

    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Top;

    public static function getNavigationGroup(): ?string
    {
        return 'Pengaturan';
    }

    public static function canAccess(): bool
    {
        return static::canAccessClusteredComponents();
    }
}
