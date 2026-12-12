<?php

namespace App\Filament\Clusters\PeriodeAkademik;

use App\Filament\Concerns\UntukPengelolaDataInduk;
use BackedEnum;
use Filament\Clusters\Cluster;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Support\Icons\Heroicon;

/**
 * Satu menu untuk tahun ajaran dan semester; keduanya tampil sebagai tab di atas halaman.
 */
class PeriodeAkademikCluster extends Cluster
{
    use UntukPengelolaDataInduk;

    protected static ?string $navigationLabel = 'Tahun ajaran dan semester';

    protected static ?string $title = 'Tahun ajaran dan semester';

    protected static ?string $clusterBreadcrumb = 'Tahun ajaran dan semester';

    protected static ?int $navigationSort = 5;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Top;
}
