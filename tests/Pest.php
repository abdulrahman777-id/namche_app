<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(function () {
        // Aset Vite tidak dibangun di CI; tes tidak bergantung pada hasil build.
        $this->withoutVite();
        // Produksi memakai locale id (.env.example); tes tidak boleh bergantung pada .env lokal.
        app()->setLocale('id');
    })
    ->in('Feature');

pest()->extend(TestCase::class)->in('Unit');
