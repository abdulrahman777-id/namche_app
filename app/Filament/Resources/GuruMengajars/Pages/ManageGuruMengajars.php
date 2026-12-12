<?php

namespace App\Filament\Resources\GuruMengajars\Pages;

use App\Filament\Resources\GuruMengajars\GuruMengajarResource;
use App\Models\GuruMengajar;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Database\Eloquent\Model;

class ManageGuruMengajars extends ManageRecords
{
    protected static string $resource = GuruMengajarResource::class;

    protected static ?string $breadcrumb = 'Guru mengajar';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tugaskan guru ke kelas')
                // Satu penugasan per kelas yang dipilih; yang sudah ada dilewati (tidak ganda).
                ->using(function (array $data): Model {
                    $dibuat = 0;
                    $terakhir = null;
                    foreach ((array) $data['kelas_ids'] as $kelasId) {
                        $terakhir = GuruMengajar::query()->firstOrCreate([
                            'guru_id' => $data['guru_id'],
                            'kelas_id' => $kelasId,
                            'mata_pelajaran_id' => $data['mata_pelajaran_id'],
                        ]);
                        $dibuat += $terakhir->wasRecentlyCreated ? 1 : 0;
                    }
                    $lewat = count((array) $data['kelas_ids']) - $dibuat;
                    if ($lewat > 0) {
                        Notification::make()->warning()->title($lewat.' kelas dilewati karena penugasannya sudah ada')->send();
                    }

                    return $terakhir;
                })
                ->successNotificationTitle('Penugasan mengajar disimpan'),
        ];
    }
}
