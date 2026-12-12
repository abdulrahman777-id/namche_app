<?php

namespace App\Filament\Clusters\Whatsapp;

use BackedEnum;
use Filament\Clusters\Cluster;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Support\Icons\Heroicon;

/** Menu WhatsApp di grup Pengaturan: tab Pengaturan Fonnte, Templat pesan, dan Log pengiriman. */
class WhatsappCluster extends Cluster
{
    protected static ?string $slug = 'whatsapp';

    protected static ?string $navigationLabel = 'WhatsApp';

    protected static ?string $title = 'WhatsApp';

    protected static ?string $clusterBreadcrumb = 'WhatsApp';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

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
