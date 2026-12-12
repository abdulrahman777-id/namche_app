<?php

use App\Enums\Peran;
use App\Enums\TipeAkun;
use App\Filament\Widgets\GuruPiketHariIni;
use App\Filament\Widgets\KehadiranHariIni;
use App\Filament\Widgets\PengumumanTerbaru;
use App\Filament\Widgets\PerluPerhatian;
use App\Filament\Widgets\SambutanAdmin;
use App\Filament\Widgets\SiswaPerTingkat;
use App\Filament\Widgets\TrenKehadiran;
use App\Models\JadwalPelajaran;
use App\Models\JurnalMengajar;
use App\Models\Pengumuman;
use App\Models\PiketPengganti;
use App\Models\Presensi;
use App\Models\Rombel;
use App\Models\SesiPembelajaran;
use App\Models\Siswa;
use App\Models\User;
use Database\Seeders\PeranDanIzinSeeder;
use Filament\Facades\Filament;
use Livewire\Livewire;

require_once __DIR__.'/../Jadwal/DasarJadwal.php';

beforeEach(function () {
    $this->seed(PeranDanIzinSeeder::class);
    Filament::setCurrentPanel('admin');
    $this->d = siapkanJadwal();
    $this->sa = User::factory()->create(['tipe' => TipeAkun::Karyawan]);
    $this->sa->assignRole(Peran::SuperAdmin->value);
    $this->actingAs($this->sa);
});

function isiPresensiHariIni(array $d): void
{
    $hari = now()->dayOfWeekIso;
    $j1 = JadwalPelajaran::query()->create(['kelas_id' => $d['k1']->id, 'mata_pelajaran_id' => $d['mtk']->id, 'guru_id' => $d['budi']->id, 'hari' => $hari, 'jam_pelajaran_id' => $d['jam'][1]->id]);
    $j2 = JadwalPelajaran::query()->create(['kelas_id' => $d['k2']->id, 'mata_pelajaran_id' => $d['bio']->id, 'guru_id' => $d['siti']->id, 'hari' => $hari, 'jam_pelajaran_id' => $d['jam'][1]->id]);

    $terisi = SesiPembelajaran::query()->create(['jadwal_pelajaran_id' => $j1->id, 'tanggal' => now()->toDateString(), 'kelas_id' => $d['k1']->id, 'guru_id_aktual' => $d['budi']->id, 'status' => 'terisi']);
    JurnalMengajar::query()->create(['sesi_id' => $terisi->id, 'materi' => 'Materi', 'kemajuan_kelas' => 'Bab 1']);
    SesiPembelajaran::query()->create(['jadwal_pelajaran_id' => $j2->id, 'tanggal' => now()->toDateString(), 'kelas_id' => $d['k2']->id, 'guru_id_aktual' => $d['siti']->id, 'status' => 'belum']);

    foreach (['hadir', 'hadir', 'terlambat', 'alpa'] as $i => $status) {
        $siswa = Siswa::query()->create(['nama' => "Siswa {$i}", 'nisn' => sprintf('50000000%02d', $i)]);
        Rombel::query()->create(['kelas_id' => $d['k1']->id, 'siswa_id' => $siswa->id, 'tanggal_mulai' => '2026-07-13']);
        Presensi::query()->create(['sesi_id' => $terisi->id, 'siswa_id' => $siswa->id, 'status' => $status]);
    }
}

it('kehadiran hari ini menghitung persen hadir dan kemajuan pengisian sesi', function () {
    isiPresensiHariIni($this->d);

    // 3 dari 4 catatan hadir atau terlambat = 75%; 1 dari 2 sesi sudah diisi.
    Livewire::test(KehadiranHariIni::class)
        ->assertSee('75')->assertSee('4 catatan presensi')
        ->assertSee('Sesi mengajar sudah diisi guru')->assertSee('1 dari 2');
});

it('kehadiran hari ini menjelaskan bila belum ada presensi', function () {
    Livewire::test(KehadiranHariIni::class)
        ->assertSee('Belum ada presensi hari ini')->assertSee('0 dari 0')->assertSee('Belum ada sesi hari ini');
});

it('perlu perhatian mengurutkan hal yang menunggu dan menandai yang beres', function () {
    // 3 guru tanpa mapel, 2 kelas tanpa wali kelas, serta kesiapan WhatsApp (belum ada Kepala Sekolah dan Waka Kurikulum); sisanya beres.
    Livewire::test(PerluPerhatian::class)
        ->assertSeeInOrder(['Guru belum punya mata pelajaran', 'Kelas belum punya wali kelas'])
        ->assertSee('3 hal perlu ditindaklanjuti')
        ->assertSee('Kepala Sekolah/Waka Kurikulum belum dapat menerima WhatsApp')->assertSeeText('Guru mengajar belum punya nomor WhatsApp: beres')
        ->assertSeeText('Izin menunggu persetujuan: beres')
        ->assertSee('Pesan WhatsApp gagal terkirim');

    $this->d['budi']->mataPelajaran()->attach($this->d['mtk']);
    $this->d['siti']->mataPelajaran()->attach($this->d['bio']);
    $this->d['dewi']->mataPelajaran()->attach($this->d['mtk']);

    Livewire::test(PerluPerhatian::class)->assertSeeText('Guru belum punya mata pelajaran: beres');
});

it('perlu perhatian menyembunyikan butir WhatsApp bagi yang tidak berhak', function () {
    $tu = User::factory()->create(['tipe' => TipeAkun::Karyawan]);
    $tu->assignRole(Peran::AdminTu->value);

    Livewire::actingAs($tu)->test(PerluPerhatian::class)
        ->assertDontSee('Pesan WhatsApp gagal terkirim')->assertSee('Password awal menunggu dicetak');
});

it('siswa per tingkat menampilkan jumlah siswa dan kelas', function () {
    isiPresensiHariIni($this->d);

    Livewire::test(SiswaPerTingkat::class)
        ->assertSee('Kelas X')->assertSee('4 siswa', false)->assertSee('2 kelas', false)
        ->assertSee('Kelas XI')->assertSee('Kelas XII');
});

it('tren kehadiran menyusun persen per hari dari presensi terbaru', function () {
    isiPresensiHariIni($this->d);

    $data = Livewire::test(TrenKehadiran::class)->instance();
    $set = (fn () => $this->getData())->call($data);

    expect($set['datasets'][0]['data'])->toBe([75.0])
        ->and($set['labels'])->toBe([now()->format('d/m')]);
});

it('guru piket hari ini menampilkan guru pengganti bila ada', function () {
    Livewire::test(GuruPiketHariIni::class)->assertSee('Belum ada guru piket untuk hari ini');

    PiketPengganti::query()->create(['guru_id' => $this->d['siti']->id, 'tanggal' => now()->toDateString()]);

    Livewire::test(GuruPiketHariIni::class)->assertSee('Siti Aminah')->assertSee('piket pengganti');
});

it('pengumuman terbaru menampilkan empat pengumuman terakhir', function () {
    foreach (range(1, 5) as $i) {
        Pengumuman::query()->create(['judul' => "Kabar {$i}", 'isi' => 'x', 'sasaran' => 'semua', 'created_at' => now()->subDays(6 - $i)]);
    }

    Livewire::test(PengumumanTerbaru::class)
        ->assertSee('Kabar 5')->assertSee('Kabar 2')->assertDontSee('Kabar 1');
});

it('dasbor admin menampilkan semua bagian dan kartu angka yang dapat diklik', function () {
    $this->get('/admin')->assertOk()
        ->assertSee('Kehadiran hari ini')->assertSee('Perlu perhatian')->assertSee('Tren kehadiran 14 hari terakhir')
        ->assertSee('Siswa per tingkat')->assertSee('Guru piket hari ini')->assertSee('Pengumuman terbaru');

    Livewire::test(SambutanAdmin::class)->assertSeeHtml('/admin/pengguna/siswas');
});
