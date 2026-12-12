<?php

namespace App\Filament\Resources\PenugasanBks\Pages;

use App\Filament\Resources\PenugasanBks\PenugasanBkResource;
use App\Models\PenugasanBk;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Database\Eloquent\Model;

class ManagePenugasanBks extends ManageRecords
{
    protected static string $resource = PenugasanBkResource::class;

    protected static ?string $breadcrumb = 'Guru BK per kelas';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tugaskan guru BK ke kelas')
                // Satu penugasan per kelas yang dicentang; yang sudah ada dilewati (tidak ganda).
                ->using(function (array $data): Model {
                    $dibuat = 0;
                    $terakhir = null;
                    foreach ((array) $data['kelas_ids'] as $kelasId) {
                        $terakhir = PenugasanBk::query()->firstOrCreate([
                            'guru_id' => $data['guru_id'],
                            'kelas_id' => $kelasId,
                            'tahun_ajaran_id' => $data['tahun_ajaran_id'],
                        ]);
                        $dibuat += $terakhir->wasRecentlyCreated ? 1 : 0;
                    }
                    $lewat = count((array) $data['kelas_ids']) - $dibuat;
                    if ($lewat > 0) {
                        Notification::make()->warning()->title($lewat.' kelas dilewati karena penugasannya sudah ada')->send();
                    }

                    return $terakhir;
                })
                ->successNotificationTitle('Penugasan guru BK disimpan'),
        ];
    }
}
