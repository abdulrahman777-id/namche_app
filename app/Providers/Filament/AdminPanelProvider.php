<?php

namespace App\Providers\Filament;

use App\Providers\Filament\Concerns\TemaPanelSekolah;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;

class AdminPanelProvider extends PanelProvider
{
    use TemaPanelSekolah;

    public function panel(Panel $panel): Panel
    {
        return $this->dasarPanel($panel)
            ->default()
            ->id('admin')
            ->path('admin')
            ->navigationGroups(['Data Induk', 'Jadwal', 'Presensi', 'Pengaturan'])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverClusters(in: app_path('Filament/Clusters'), for: 'App\Filament\Clusters')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([]);
    }
}
