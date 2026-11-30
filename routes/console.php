<?php

use App\Jobs\BentukSesiHarianJob;
use App\Jobs\KirimNotifikasiWaJob;
use Illuminate\Support\Facades\Schedule;

// Pembentukan sesi harian (FR-09). Waktu mengikuti zona waktu aplikasi (Asia/Jakarta).
Schedule::job(new BentukSesiHarianJob)->dailyAt('05:00')->name('bentuk-sesi-harian')->withoutOverlapping();

// Kirim notifikasi WhatsApp yang jatuh tempo (FR-15); jeda acak antar pesan diatur di pengaturan.
Schedule::job(new KirimNotifikasiWaJob)->everyMinute()->name('kirim-notifikasi-wa')->withoutOverlapping();
