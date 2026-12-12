<?php

namespace App\Filament\Resources\NotifikasiWas\Pages;

use App\Enums\StatusNotifikasi;
use App\Filament\Resources\NotifikasiWas\NotifikasiWaResource;
use App\Models\NotifikasiWa;
use App\Services\Fonnte\PengirimAntrean;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;

class ManageNotifikasiWas extends ManageRecords
{
    protected static string $resource = NotifikasiWaResource::class;

    protected static ?string $breadcrumb = 'Log pengiriman';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('kirimUlangSemua')->label('Kirim ulang semua yang gagal')->color('gray')
                ->visible(fn () => NotifikasiWa::query()->where('status', StatusNotifikasi::Gagal->value)->exists())
                ->requiresConfirmation()
                ->action(function (PengirimAntrean $pengirim) {
                    $jumlah = 0;
                    NotifikasiWa::query()->where('status', StatusNotifikasi::Gagal->value)->orderBy('id')->limit(500)
                        ->each(function (NotifikasiWa $pesan) use ($pengirim, &$jumlah) {
                            $jumlah += $pengirim->kirimUlang($pesan) ? 1 : 0;
                        });
                    Notification::make()->success()->title("{$jumlah} pesan diantrekan ulang")->send();
                }),
        ];
    }
}
