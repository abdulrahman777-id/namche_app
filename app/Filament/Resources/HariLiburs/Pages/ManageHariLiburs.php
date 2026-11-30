<?php

namespace App\Filament\Resources\HariLiburs\Pages;

use App\Actions\Sesi\TandaiHariLibur;
use App\Filament\Resources\HariLiburs\HariLiburResource;
use App\Models\HariLibur;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Database\Eloquent\Model;

class ManageHariLiburs extends ManageRecords
{
    protected static string $resource = HariLiburResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->using(function (array $data): Model {
                    app(TandaiHariLibur::class)->jalankan($data['tanggal'], $data['keterangan'] ?? null);

                    return HariLibur::query()->whereDate('tanggal', $data['tanggal'])->firstOrFail();
                }),
        ];
    }
}
