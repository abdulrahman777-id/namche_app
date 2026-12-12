<?php

use App\Jobs\BentukSesiHarianJob;
use App\Jobs\KirimNotifikasiWaJob;
use App\Services\Operasional\PemeriksaKesehatan;
use Illuminate\Support\Facades\Schedule;

// Pembentukan sesi harian (FR-09). Waktu mengikuti zona waktu aplikasi (Asia/Jakarta).
Schedule::job(new BentukSesiHarianJob)->dailyAt('05:00')->name('bentuk-sesi-harian')->withoutOverlapping();

// Kirim notifikasi WhatsApp yang jatuh tempo (FR-15); jeda acak antar pesan diatur di pengaturan.
Schedule::job(new KirimNotifikasiWaJob)->everyMinute()->name('kirim-notifikasi-wa')->withoutOverlapping();

// Pengingat sesi belum terisi ke guru (15:30) dan ringkasan jam kosong ke Kepala Sekolah/Waka Kurikulum (16:30).
// Idempoten: kunci pencegah ganda per guru per hari; hari tanpa sesi tidak menghasilkan pesan.
Schedule::command('presensi:ingatkan')->weekdays()->dailyAt('15:30')->name('pengingat-sesi-guru')->withoutOverlapping();
Schedule::command('presensi:ingatkan --ringkasan')->weekdays()->dailyAt('16:30')->name('ringkasan-jam-kosong')->withoutOverlapping();

// Detak penjadwal (dipantau kesehatan:periksa), pemeriksaan kesehatan tiap jam, dan retensi data harian.
Schedule::call(fn () => PemeriksaKesehatan::catatDetak())->everyMinute()->name('detak-penjadwal');
Schedule::command('kesehatan:periksa --catat')->hourly()->name('periksa-kesehatan')->withoutOverlapping();
Schedule::command('data:bersihkan')->dailyAt('03:30')->name('bersihkan-data-lama')->withoutOverlapping();
