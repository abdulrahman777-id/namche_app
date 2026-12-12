<?php

namespace App\Filament\Resources\Gurus\Pages;

use App\Actions\Akun\BuatAkunAction;
use App\Enums\Peran;
use App\Enums\TipeAkun;
use App\Filament\Resources\Gurus\GuruResource;
use App\Models\Guru;
use App\Models\PasswordAwal;
use App\Models\User;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateGuru extends CreateRecord
{
    protected static string $resource = GuruResource::class;

    /** Akun login dibuat otomatis (username NIP, atau email bila tanpa NIP) dengan password awal acak. */
    protected function afterCreate(): void
    {
        /** @var Guru $guru */
        $guru = $this->record;
        $username = $guru->nip ?: $guru->email;

        if ($username === null || User::query()->where('username', $username)->exists()) {
            Notification::make()->title('Guru tersimpan tanpa akun: isi NIP atau email yang belum dipakai.')->warning()->send();

            return;
        }

        $hasil = app(BuatAkunAction::class)->jalankan($guru->nama, $username, TipeAkun::Guru, [Peran::Guru], $guru->email);
        $guru->forceFill(['user_id' => $hasil['user']->id])->save();
        PasswordAwal::query()->updateOrCreate(['user_id' => $hasil['user']->id], ['password' => $hasil['passwordAwal'], 'kelompok' => 'Guru']);

        Notification::make()->title('Akun dibuat. Cetak password awal di Akun → Password awal.')->success()->send();
    }
}
