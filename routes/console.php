<?php

use App\Jobs\BentukSesiHarianJob;
use Illuminate\Support\Facades\Schedule;

// Pembentukan sesi harian (FR-09). Waktu mengikuti zona waktu aplikasi (Asia/Jakarta).
Schedule::job(new BentukSesiHarianJob)->dailyAt('05:00')->name('bentuk-sesi-harian')->withoutOverlapping();
