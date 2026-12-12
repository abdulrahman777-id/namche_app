<?php

namespace App\Filament\Clusters\Pengguna;

use App\Filament\Concerns\UntukPengelolaDataInduk;
use BackedEnum;
use Filament\Clusters\Cluster;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Support\Icons\Heroicon;

/**
 * Satu menu "Pengguna" untuk data siswa, guru, dan karyawan.
 * Ketiganya tampil sebagai tab di atas halaman (sub-navigasi cluster).
 */
class PenggunaCluster extends Cluster
{
    use UntukPengelolaDataInduk;

    protected static ?string $navigationLabel = 'Pengguna';

    protected static ?string $title = 'Pengguna';

    protected static ?string $clusterBreadcrumb = 'Pengguna';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Top;
}
