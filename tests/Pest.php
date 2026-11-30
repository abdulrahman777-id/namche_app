<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(function () {
        // Aset Vite tidak dibangun di CI; tes tidak bergantung pada hasil build.
        $this->withoutVite();
    })
    ->in('Feature');

pest()->extend(TestCase::class)->in('Unit');
