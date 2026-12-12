<?php

use App\Actions\Presensi\SimpanSesiGuru;
use App\Enums\Peran;
use App\Livewire\Jurnal\DaftarJurnal;
use App\Livewire\Wali\RekapKelas;
use App\Models\AuditLog;
use App\Models\BidangWaka;
use App\Models\Guru;
use App\Models\JadwalPelajaran;
use App\Models\JurnalMengajar;
use App\Models\PenugasanWaka;
use App\Models\Presensi;
use App\Models\SesiPembelajaran;
use Database\Seeders\PeranDanIzinSeeder;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

require_once __DIR__.'/DasarPresensi.php';

beforeEach(function () {
    $this->seed(PeranDanIzinSeeder::class);
    $this->d = siapkanPresensi();
    app(SimpanSesiGuru::class)->jalankan($this->d['sesi'], $this->d['userBudi'], [
        $this->d['siswa']['Budi']->id => ['status' => 'alpa'],
        $this->d['siswa']['Citra']->id => ['status' => 'sakit', 'keterangan' => 'Demam'],
    ], ['materi' => 'Persamaan linear', 'kegiatan' => 'Latihan soal', 'kemajuan_kelas' => 'Bab 1'], true);
});

afterEach(fn () => Carbon::setTestNow());

describe('rekap kelas wali kelas', function () {
    it('menampilkan presensi semua siswa dan jurnal hari itu', function () {
        $this->actingAs($this->d['userSiti'])->get(route('wali.rekap'))
            ->assertOk()
            ->assertSee('X E-1')->assertSee('Ani')->assertSee('Budi')
            ->assertSee('Persamaan linear')
            ->assertSee('Budi, jam 1: Alpa', false);
    });

    it('wali kelas mengoreksi presensi dengan alasan dan tercatat di audit log', function () {
        waktuUji('2026-12-15', '09:00:00'); // jauh setelah batas guru

        $sesi = $this->d['sesi'];
        Livewire::actingAs($this->d['userSiti'])->test(RekapKelas::class)
            ->set('tanggal', SENIN_UJI)
            ->call('mulaiKoreksi', $sesi->id, $this->d['siswa']['Budi']->id)
            ->set('koreksiStatus', 'sakit')
            ->set('koreksiAlasan', 'Surat dokter')
            ->call('simpanKoreksi')
            ->assertHasNoErrors()
            ->assertSee('dikoreksi dan dicatat di audit log');

        expect(Presensi::query()->where('siswa_id', $this->d['siswa']['Budi']->id)->value('status')->value)->toBe('sakit')
            ->and(AuditLog::query()->where('aksi', 'presensi.koreksi')->latest('id')->first()->alasan)->toBe('Surat dokter');
    });

    it('menolak koreksi tanpa alasan', function () {
        Livewire::actingAs($this->d['userSiti'])->test(RekapKelas::class)
            ->call('mulaiKoreksi', $this->d['sesi']->id, $this->d['siswa']['Budi']->id)
            ->set('koreksiStatus', 'hadir')
            ->call('simpanKoreksi')
            ->assertHasErrors(['alasan']);

        expect(Presensi::query()->where('siswa_id', $this->d['siswa']['Budi']->id)->value('status')->value)->toBe('alpa');
    });

    it('hanya untuk wali kelas atau super admin', function () {
        $this->actingAs($this->d['userBudi'])->get(route('wali.rekap'))->assertForbidden();
        $this->actingAs(akun(Peran::KepalaSekolah))->get(route('wali.rekap'))->assertForbidden();
        $this->actingAs(akun(Peran::WaliKelas))->get(route('wali.rekap'))->assertForbidden(); // belum ditugaskan
        $this->actingAs(akun(Peran::SuperAdmin))->get(route('wali.rekap'))->assertOk();
    });

    it('wali kelas tidak dapat memilih kelas lain', function () {
        Livewire::actingAs($this->d['userSiti'])->test(RekapKelas::class)
            ->set('kelasId', $this->d['k2']->id)
            ->assertForbidden();
    });

    it('menampilkan pesan bila tidak ada sesi pada tanggal itu', function () {
        Livewire::actingAs($this->d['userSiti'])->test(RekapKelas::class)
            ->set('tanggal', '2026-12-09')
            ->assertSee('Tidak ada sesi pada tanggal ini');
    });

    it('tidak dapat mengoreksi sesi kelas lain lewat manipulasi permintaan', function () {
        $sesiLain = SesiPembelajaran::query()->create([
            'jadwal_pelajaran_id' => JadwalPelajaran::query()->create([
                'kelas_id' => $this->d['k2']->id, 'mata_pelajaran_id' => $this->d['bio']->id, 'guru_id' => $this->d['dewi']->id,
                'hari' => 1, 'jam_pelajaran_id' => $this->d['jam'][2]->id,
            ])->id,
            'kelas_id' => $this->d['k2']->id, 'tanggal' => SENIN_UJI, 'guru_id_aktual' => $this->d['dewi']->id, 'status' => 'belum',
        ]);

        Livewire::actingAs($this->d['userSiti'])->test(RekapKelas::class)
            ->call('mulaiKoreksi', $sesiLain->id, $this->d['siswa']['Ani']->id)
            ->assertNotFound();
    });
});

describe('jurnal mengajar', function () {
    it('kepala sekolah dan super admin melihat semua jurnal', function () {
        foreach ([akun(Peran::KepalaSekolah), akun(Peran::SuperAdmin)] as $user) {
            $this->actingAs($user)->get(route('jurnal'))->assertOk()->assertSee('Persamaan linear')->assertSee('Seluruh sekolah');
        }
    });

    it('waka Kurikulum melihat semua jurnal; waka Kesiswaan tidak', function () {
        $kur = akun(Peran::Waka, $this->d['dewi']);
        PenugasanWaka::query()->create(['guru_id' => $this->d['dewi']->id, 'bidang_id' => BidangWaka::query()->where('nama', 'Kurikulum')->value('id'), 'tahun_ajaran_id' => $this->d['ta']->id]);

        $guruKes = Guru::query()->create(['nama' => 'Waka Kes', 'nik' => '55']);
        $kes = akun(Peran::Waka, $guruKes);
        PenugasanWaka::query()->create(['guru_id' => $guruKes->id, 'bidang_id' => BidangWaka::query()->where('nama', 'Kesiswaan')->value('id'), 'tahun_ajaran_id' => $this->d['ta']->id]);

        $this->actingAs($kur)->get(route('jurnal'))->assertOk()->assertSee('Persamaan linear');
        $this->actingAs($kes)->get(route('jurnal'))->assertForbidden();
    });

    it('wali kelas hanya melihat jurnal kelasnya', function () {
        $sesiLain = SesiPembelajaran::query()->create([
            'jadwal_pelajaran_id' => JadwalPelajaran::query()->create([
                'kelas_id' => $this->d['k2']->id, 'mata_pelajaran_id' => $this->d['bio']->id, 'guru_id' => $this->d['dewi']->id,
                'hari' => 1, 'jam_pelajaran_id' => $this->d['jam'][2]->id,
            ])->id,
            'kelas_id' => $this->d['k2']->id, 'tanggal' => SENIN_UJI, 'guru_id_aktual' => $this->d['dewi']->id, 'status' => 'terisi',
        ]);
        JurnalMengajar::query()->create(['sesi_id' => $sesiLain->id, 'materi' => 'Materi kelas lain yang rahasia']);

        $this->actingAs($this->d['userSiti'])->get(route('jurnal'))
            ->assertOk()->assertSee('Persamaan linear')->assertDontSee('Materi kelas lain yang rahasia')->assertSee('Kelas yang Anda ampu');
    });

    it('guru biasa, siswa, dan orang tua tidak dapat melihat daftar jurnal', function () {
        foreach ([$this->d['userBudi'], akun(Peran::Siswa), akun(Peran::OrangTua), akun(Peran::AdminTu)] as $user) {
            $this->actingAs($user)->get(route('jurnal'))->assertForbidden();
        }
    });

    it('dapat disaring menurut guru dan rentang tanggal', function () {
        Livewire::actingAs(akun(Peran::KepalaSekolah))->test(DaftarJurnal::class)
            ->set('dari', SENIN_UJI)->set('sampai', SENIN_UJI)
            ->assertSee('Persamaan linear')
            ->set('guruId', $this->d['dewi']->id)
            ->assertDontSee('Persamaan linear')
            ->set('guruId', null)->set('dari', '2026-12-08')->set('sampai', '2026-12-10')
            ->assertSee('Tidak ada jurnal pada rentang ini');
    });
});

describe('menu beranda', function () {
    it('menampilkan menu sesuai peran', function () {
        $this->actingAs($this->d['userBudi'])->get(route('beranda'))->assertOk()->assertSee('Sesi mengajar hari ini')->assertDontSee('Rekap kelas');
        $this->actingAs($this->d['userSiti'])->get(route('beranda'))->assertSee('Rekap kelas dan koreksi presensi')->assertSee('Jurnal mengajar');
        $this->actingAs(akun(Peran::KepalaSekolah))->get(route('beranda'))->assertSee('Jurnal mengajar')->assertDontSee('Sesi mengajar hari ini');
        $this->actingAs(akun(Peran::Siswa))->get(route('beranda'))->assertDontSee('Sesi mengajar hari ini')->assertDontSee('Jurnal mengajar');
    });
});
