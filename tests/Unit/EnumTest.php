<?php

use App\Actions\Akun\GantiPasswordAction;
use App\Actions\Akun\MasukAction;
use App\Enums\Izin;
use App\Enums\Peran;

it('setiap peran memiliki label berbahasa Indonesia', function () {
    foreach (Peran::cases() as $peran) {
        expect($peran->label())->not->toBeEmpty();
    }
});

it('ada tepat sepuluh peran sesuai PRD', function () {
    expect(Peran::cases())->toHaveCount(10);
});

it('nama permission unik dan berformat kebab-case', function () {
    $nilai = array_map(fn (Izin $i) => $i->value, Izin::cases());

    expect($nilai)->toBe(array_values(array_unique($nilai)));

    foreach ($nilai as $nama) {
        expect($nama)->toMatch('/^[a-z]+(-[a-z]+)*$/');
    }
});

it('batas keamanan login sesuai PRD', function () {
    expect(GantiPasswordAction::MIN_KARAKTER)->toBe(8)
        ->and(MasukAction::MAKS_PERCOBAAN)->toBeGreaterThan(0)
        ->and(MasukAction::DETIK_KUNCI)->toBeGreaterThan(0);
});
