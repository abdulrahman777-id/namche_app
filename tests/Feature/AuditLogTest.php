<?php

use App\Actions\Audit\CatatAudit;
use App\Models\AuditLog;
use App\Models\TahunAjaran;
use App\Models\User;

it('menyimpan pelaku, objek, nilai lama dan baru, serta alasan', function () {
    $pelaku = User::factory()->create();
    $objek = TahunAjaran::query()->create([
        'nama' => '2026/2027',
        'tanggal_mulai' => '2026-07-13',
        'tanggal_selesai' => '2027-06-26',
    ]);

    $this->actingAs($pelaku);

    app(CatatAudit::class)->jalankan(
        'presensi.koreksi',
        $objek,
        ['status' => 'alpa'],
        ['status' => 'sakit'],
        'Surat dokter menyusul',
    );

    $log = AuditLog::query()->latest('id')->first();

    expect($log->user_id)->toBe($pelaku->id)
        ->and($log->aksi)->toBe('presensi.koreksi')
        ->and($log->objek_tipe)->toBe(TahunAjaran::class)
        ->and($log->objek_id)->toBe((string) $objek->id)
        ->and($log->nilai_lama)->toBe(['status' => 'alpa'])
        ->and($log->nilai_baru)->toBe(['status' => 'sakit'])
        ->and($log->alasan)->toBe('Surat dokter menyusul')
        ->and($log->waktu)->not->toBeNull();
});

it('boleh mencatat tanpa pelaku maupun objek', function () {
    app(CatatAudit::class)->jalankan('sistem.mulai');

    $log = AuditLog::query()->latest('id')->first();

    expect($log->user_id)->toBeNull()->and($log->objek_tipe)->toBeNull();
});
