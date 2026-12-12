<?php

use App\Jobs\BentukSesiHarianJob;
use App\Jobs\KirimNotifikasiWaJob;
use App\Services\Operasional\PemeriksaKesehatan;
use Illuminate\Support\Facades\Schedule;

// Pembentukan sesi harian (FR-09). Waktu mengikuti zona waktu aplikasi (Asia/Jakarta).
Schedule::job(new BentukSesiHarianJob)->dailyAt('05:00')->name('bentuk-sesi-harian')->withoutOverlapping();

// Kirim notifikasi WhatsApp yang jatuh tempo (FR-15); jeda acak antar pesan diatur di pengaturan.
Schedule::job(new KirimNotifikasiWaJob)->everyMinute()->name('kirim-notifikasi-wa')->withoutOverlapping();

// Pengingat sesi belum terisi ke guru dan ringkasan jam kosong ke Kepala Sekolah/Waka Kurikulum. Jamnya diatur di
// Pengaturan WhatsApp; tiap jenis dikerjakan sekali per hari kerja pada pemeriksaan pertama sesudah jam itu.
Schedule::command('presensi:ingatkan --otomatis')->weekdays()->everyFiveMinutes()->name('pengingat-presensi-guru')->withoutOverlapping();

// Detak penjadwal (dipantau kesehatan:periksa), pemeriksaan kesehatan tiap jam, dan retensi data harian.
Schedule::call(fn () => PemeriksaKesehatan::catatDetak())->everyMinute()->name('detak-penjadwal');
Schedule::command('kesehatan:periksa --catat')->hourly()->name('periksa-kesehatan')->withoutOverlapping();
Schedule::command('data:bersihkan')->dailyAt('03:30')->name('bersihkan-data-lama')->withoutOverlapping();
