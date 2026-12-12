<?php

namespace App\Filament\Resources\TemplatWas\Pages;

use App\Enums\KejadianWa;
use App\Filament\Resources\TemplatWas\TemplatWaResource;
use App\Models\TemplatWa;
use Filament\Resources\Pages\ManageRecords;

class ManageTemplatWas extends ManageRecords
{
    protected static string $resource = TemplatWaResource::class;

    protected static ?string $breadcrumb = 'Templat pesan';

    /** Pastikan setiap kejadian punya baris templat (bawaan) agar dapat diubah. */
    public function mount(): void
    {
        foreach (KejadianWa::cases() as $kejadian) {
            TemplatWa::query()->firstOrCreate(['kejadian' => $kejadian->value], ['isi' => $kejadian->templatBawaan(), 'aktif' => true]);
        }

        parent::mount();
    }
}
