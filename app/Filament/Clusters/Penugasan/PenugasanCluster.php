<?php

namespace App\Filament\Clusters\Penugasan;

use App\Filament\Concerns\UntukPengelolaDataInduk;
use BackedEnum;
use Filament\Clusters\Cluster;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Support\Icons\Heroicon;

/**
 * Satu menu untuk penugasan tambahan guru: wali kelas, guru BK per kelas, dan wakil kepala sekolah.
 * Ketiganya tampil sebagai tab di atas halaman.
 */
class PenugasanCluster extends Cluster
{
    use UntukPengelolaDataInduk;

    protected static ?string $navigationLabel = 'Penugasan';

    protected static ?string $title = 'Penugasan';

    protected static ?string $clusterBreadcrumb = 'Penugasan';

    protected static ?int $navigationSort = 6;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Top;
}
