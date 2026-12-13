<?php

namespace App\Filament\Resources\GuruMengajars\Pages;

use App\Actions\Penugasan\BuatPenugasanDariJadwal;
use App\Filament\Resources\GuruMengajars\GuruMengajarResource;
use App\Models\GuruMengajar;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use RuntimeException;

class ManageGuruMengajars extends ManageRecords
{
    protected static string $resource = GuruMengajarResource::class;

    protected static ?string $breadcrumb = 'Guru mengajar';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('dari_jadwal')
                ->label('Buat dari jadwal')
                ->icon(Heroicon::OutlinedSparkles)
                ->color('gray')
                ->modalHeading('Buat penugasan dari jadwal pelajaran')
                ->modalDescription(fn () => self::ringkasanDariJadwal())
                ->modalSubmitActionLabel('Buat penugasan')
                ->action(function () {
                    try {
                        $h = app(BuatPenugasanDariJadwal::class)->jalankan();
                    } catch (RuntimeException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();

                        return;
                    }
                    Notification::make()->success()->title($h['penugasan_baru'].' penugasan dibuat, '.$h['guru_mapel_baru'].' mata pelajaran guru ditambahkan')->send();
                }),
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

    private static function ringkasanDariJadwal(): string
    {
        try {
            $h = app(BuatPenugasanDariJadwal::class)->hitung();
        } catch (RuntimeException $e) {
            return $e->getMessage();
        }
        if ($h['jadwal'] === 0) {
            return 'Belum ada jadwal pelajaran pada tahun ajaran aktif. Impor jadwal terlebih dahulu.';
        }

        return 'Dari '.$h['jadwal'].' jadwal pelajaran tahun ajaran aktif: '.$h['penugasan_baru'].' penugasan baru akan dibuat ('.$h['penugasan_ada'].' sudah ada) dan '
            .$h['guru_mapel_baru'].' mata pelajaran ditambahkan ke guru (Guru mapel). Penugasan yang sudah ada tidak diubah atau dihapus'
            .($h['tanpa_jadwal'] > 0 ? '; '.$h['tanpa_jadwal'].' penugasan yang ada tidak punya jadwal dan dibiarkan.' : '.');
    }
}
