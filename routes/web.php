<?php

use App\Actions\Audit\CatatAudit;
use App\Http\Controllers\CetakDashboardController;
use App\Http\Controllers\CetakPasswordAwalController;
use App\Http\Controllers\EksporDashboardController;
use App\Http\Controllers\LampiranIzinController;
use App\Http\Controllers\LampiranIzinMengajarController;
use App\Http\Controllers\UnduhMasalahImporController;
use App\Http\Controllers\UnduhTemplateGuruController;
use App\Http\Controllers\UnduhTemplateJadwalController;
use App\Http\Controllers\UnduhTemplateJamPelajaranController;
use App\Http\Controllers\UnduhTemplateKalenderController;
use App\Http\Controllers\UnduhTemplateKaryawanController;
use App\Http\Controllers\UnduhTemplateMataPelajaranController;
use App\Http\Controllers\UnduhTemplatePenugasanController;
use App\Http\Controllers\UnduhTemplateRuangController;
use App\Livewire\Beranda;
use App\Livewire\Bk\CatatanSiswa;
use App\Livewire\Bk\DaftarSiswaBk;
use App\Livewire\Bk\RujukanMasuk;
use App\Livewire\Bk\RujukanSaya;
use App\Livewire\Dashboard\KehadiranSekolah;
use App\Livewire\GantiPassword;
use App\Livewire\Guru\IsiSesi;
use App\Livewire\Guru\SesiHariIni;
use App\Livewire\Izin\DetailIzin;
use App\Livewire\Izin\FormIzinHarian;
use App\Livewire\Izin\FormIzinPerJam;
use App\Livewire\Izin\IzinSaya;
use App\Livewire\Izin\Persetujuan;
use App\Livewire\IzinMengajar\IzinMengajarSaya;
use App\Livewire\Jurnal\DaftarJurnal;
use App\Livewire\LupaPassword;
use App\Livewire\Masuk;
use App\Livewire\Pengumuman\DaftarPengumuman;
use App\Livewire\Pengumuman\KelolaPengumuman;
use App\Livewire\PresensiSaya;
use App\Livewire\Supervisi\KehadiranGuru;
use App\Livewire\VerifikasiWa;
use App\Livewire\Wali\RekapKelas;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/beranda');

Route::get('/masuk', Masuk::class)->middleware('guest')->name('masuk');
Route::get('/lupa-password', LupaPassword::class)->middleware('guest')->name('lupa.password');

Route::middleware('auth')->group(function () {
    Route::get('/ganti-password', GantiPassword::class)->name('password.ganti');

    Route::post('/keluar', function (Request $request, CatatAudit $audit) {
        /** @var User $user */
        $user = $request->user();
        $audit->jalankan('logout', $user);
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // Hapus salinan offline (Cache Storage) milik pengguna ini dari perangkat.
        return redirect()->route('masuk')->header('Clear-Site-Data', '"cache"');
    })->name('keluar');

    Route::middleware('paksa.ganti.password')->get('/verifikasi-wa', VerifikasiWa::class)->name('verifikasi.wa');

    Route::middleware(['paksa.ganti.password', 'paksa.verifikasi.wa'])->group(function () {
        Route::get('/beranda', Beranda::class)->name('beranda');

        Route::middleware('modul:presensi_jurnal')->group(function () {
            Route::get('/guru/sesi', SesiHariIni::class)->name('guru.sesi');
            Route::get('/guru/sesi/{sesi}', IsiSesi::class)->name('guru.sesi.isi');
            Route::get('/wali/rekap', RekapKelas::class)->name('wali.rekap');
            Route::get('/jurnal', DaftarJurnal::class)->name('jurnal');

            Route::get('/izin', IzinSaya::class)->name('izin');
            Route::get('/izin/harian/baru', FormIzinHarian::class)->name('izin.harian.baru');
            Route::get('/izin/jam/baru', FormIzinPerJam::class)->name('izin.jam.baru');
            Route::get('/izin/{izin}', DetailIzin::class)->name('izin.detail')->whereNumber('izin');
            Route::get('/izin/{izin}/lampiran', LampiranIzinController::class)->name('izin.lampiran')->whereNumber('izin');
            Route::get('/persetujuan', Persetujuan::class)->name('persetujuan');
            Route::get('/izin-mengajar', IzinMengajarSaya::class)->name('izin.mengajar');
            Route::get('/izin-mengajar/{izin}/lampiran', LampiranIzinMengajarController::class)->name('izin.mengajar.lampiran')->whereNumber('izin');

            Route::get('/presensi', PresensiSaya::class)->name('presensi.saya');
        });

        Route::middleware('modul:bk')->group(function () {
            Route::get('/bk', DaftarSiswaBk::class)->name('bk');
            Route::get('/bk/siswa/{siswa}', CatatanSiswa::class)->name('bk.siswa')->whereNumber('siswa');
            Route::get('/bk/rujukan', RujukanMasuk::class)->name('bk.rujukan');
            Route::get('/rujukan', RujukanSaya::class)->name('rujukan');
        });
        Route::middleware('modul:presensi_jurnal')->group(function () {
            Route::get('/supervisi', KehadiranGuru::class)->name('supervisi');
            Route::get('/dashboard', KehadiranSekolah::class)->name('dashboard');
            Route::get('/dashboard/ekspor', EksporDashboardController::class)->name('dashboard.ekspor')->middleware('throttle:10,1');
            Route::get('/dashboard/cetak', CetakDashboardController::class)->name('dashboard.cetak')->middleware('throttle:10,1');
        });
        Route::get('/pengumuman', DaftarPengumuman::class)->name('pengumuman');
        Route::get('/pengumuman/kelola', KelolaPengumuman::class)->name('pengumuman.kelola');
    });

    Route::middleware(['paksa.ganti.password', 'can:kelola-akun'])->group(function () {
        Route::get('/alat/cetak-password-awal', CetakPasswordAwalController::class)->name('password-awal.cetak');
    });

    Route::middleware(['paksa.ganti.password', 'can:kelola-jadwal-piket'])->group(function () {
        Route::get('/alat/template-jadwal', UnduhTemplateJadwalController::class)->name('template-jadwal.unduh');
        Route::get('/alat/template-mata-pelajaran', UnduhTemplateMataPelajaranController::class)->name('template-mapel.unduh');
        Route::get('/alat/template-kalender-pendidikan', UnduhTemplateKalenderController::class)->name('template-kaldik.unduh');
        Route::get('/alat/template-jam-pelajaran', UnduhTemplateJamPelajaranController::class)->name('template-jam.unduh');
    });

    Route::middleware(['paksa.ganti.password', 'can:kelola-data-induk'])->group(function () {
        Route::get('/alat/template-guru', UnduhTemplateGuruController::class)->name('template-guru.unduh');
        Route::get('/alat/template-karyawan', UnduhTemplateKaryawanController::class)->name('template-karyawan.unduh');
        Route::get('/alat/template-ruang', UnduhTemplateRuangController::class)->name('template-ruang.unduh');
        Route::get('/alat/template-penugasan', UnduhTemplatePenugasanController::class)->name('template-penugasan.unduh');
        Route::get('/alat/impor/{impor}/masalah', UnduhMasalahImporController::class)->name('impor.masalah');
    });
});
