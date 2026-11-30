<?php

use App\Models\Guru;
use App\Models\OrangTua;
use App\Services\PengaturanSekolah;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;

require_once __DIR__.'/../Izin/DasarIzin.php';

const TOKEN_UJI = 'tokenRAHASIA-1234';

/**
 * Aktifkan integrasi: token terisi (jam kirim 06:00–20:00 dan jeda 5–15 detik adalah nilai bawaan) dan Http::fake.
 *
 * @param  array<string, mixed>|null  $tiruan  null = /send selalu sukses
 */
function aktifkanWa(?array $tiruan = null, string $token = TOKEN_UJI): void
{
    app(PengaturanSekolah::class)->simpanRahasia('wa.token', $token);

    // Pabrik baru: Http::fake biasa hanya menambah stub, dan stub pertama yang cocok menang.
    $pabrik = new Factory;
    $pabrik->fake($tiruan ?? ['api.fonnte.com/send' => Http::response(['status' => true, 'detail' => 'success! message in queue', 'id' => ['1']])]);
    Http::swap($pabrik);
}

/** Tambahkan nomor terverifikasi untuk orang tua Ani (ibu) dan, opsional, Budi. */
function verifikasiOrangTua(OrangTua|int $ortu, string $nomor = '081234567801'): void
{
    $id = $ortu instanceof OrangTua ? $ortu->id : $ortu;
    OrangTua::query()->findOrFail($id)->update(['no_wa' => $nomor, 'no_wa_terverifikasi_pada' => now()]);
}

function nomorGuru(Guru $guru, string $nomor): void
{
    $guru->update(['no_wa' => $nomor]);
}

/** @return array<int, array{target: string, message: string}> permintaan /send yang dikirim */
function permintaanKirim(): array
{
    return collect(Http::recorded())
        ->filter(fn ($pasangan) => str_ends_with($pasangan[0]->url(), '/send'))
        ->map(fn ($pasangan) => $pasangan[0]->data())
        ->values()->all();
}
