<?php

use App\Enums\Peran;
use App\Livewire\Supervisi\KehadiranGuru;
use App\Models\BidangWaka;
use App\Models\Guru;
use App\Models\JadwalPelajaran;
use App\Models\JurnalMengajar;
use App\Models\PenugasanWaka;
use App\Models\SesiPembelajaran;
use App\Services\Supervisi\SupervisiSesi;
use Database\Seeders\PeranDanIzinSeeder;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

require_once __DIR__.'/DasarFase7.php';

/** Atur sesi pada tanggal dan jadwal tertentu. */
function sesiSupervisi(array $d, string $tanggal, string $status, ?string $diisi = null, $jadwal = null, ?Guru $aktual = null): SesiPembelajaran
{
    $jadwal ??= $d['jadwal'];
    $sesi = SesiPembelajaran::query()->where('jadwal_pelajaran_id', $jadwal->id)->whereDate('tanggal', $tanggal)->first()
        ?? SesiPembelajaran::query()->create(['jadwal_pelajaran_id' => $jadwal->id, 'tanggal' => $tanggal, 'kelas_id' => $jadwal->kelas_id, 'guru_id_aktual' => $jadwal->guru_id, 'status' => 'belum']);
    $sesi->update(['status' => $status, 'diisi_pada' => $diisi, 'guru_id_aktual' => ($aktual ?? $jadwal->guru)->id]);
    if ($status !== 'belum') {
        // Terisi = presensi dan kemajuan kelas tersimpan.
        JurnalMengajar::query()->updateOrCreate(['sesi_id' => $sesi->id], ['materi' => 'Materi uji', 'kemajuan_kelas' => 'Bab selesai']);
    }

    return $sesi->refresh();
}

beforeEach(function () {
    $this->seed(PeranDanIzinSeeder::class);
    $this->d = siapkanIzin(); // 7 Des 08:00; sesi jam 1 (07:00–07:45) 'belum', sesi2 jam 2 (07:45–08:30) 'belum'
    $d = $this->d;
    $this->tepat = sesiSupervisi($d, '2026-12-01', 'selesai', '2026-12-01 10:00:00');
    $this->terlambat = sesiSupervisi($d, '2026-12-02', 'selesai', '2026-12-04 09:00:00');
    $this->pengganti = sesiSupervisi($d, '2026-12-03', 'selesai', '2026-12-03 09:00:00', null, $d['dewi']);
    $this->penggantiTerlambat = sesiSupervisi($d, '2026-12-04', 'selesai', '2026-12-06 09:00:00', null, $d['dewi']);
    $this->belumDiisi = $d['sesi']; // 7 Des jam 1, sudah lewat pukul 07:45
    // Jam 2 (berakhir 08:30) belum berlangsung pada pukul 08:00.

    $this->kepsek = akun(Peran::KepalaSekolah);
    $this->tu = akun(Peran::AdminTu);
    $this->wakaKur = akun(Peran::Waka, $wk = Guru::query()->create(['nama' => 'Waka Kurikulum', 'nik' => '802']));
    PenugasanWaka::query()->create(['guru_id' => $wk->id, 'bidang_id' => BidangWaka::query()->where('nama', 'Kurikulum')->value('id'), 'tahun_ajaran_id' => $d['ta']->id]);
    $this->supervisi = app(SupervisiSesi::class);
    $this->dari = Carbon::parse('2026-12-01');
    $this->sampai = Carbon::parse('2026-12-07');
});

afterEach(fn () => Carbon::setTestNow());

describe('kategori', function () {
    it('mengelompokkan sesi menurut prioritas dan mengabaikan yang belum berlangsung', function () {
        expect($this->supervisi->hitung($this->dari, $this->sampai, null, null))->toBe(['belum_diisi' => 1, 'izin' => 0, 'pengganti' => 2, 'terlambat' => 1, 'tepat_waktu' => 1]);

        $ids = fn (string $k) => $this->supervisi->kueri($this->dari, $this->sampai, null, null, $k)->pluck('s.id')->sort()->values()->all();
        expect($ids('tepat_waktu'))->toBe([$this->tepat->id])
            ->and($ids('terlambat'))->toBe([$this->terlambat->id])
            ->and($ids('pengganti'))->toBe(collect([$this->pengganti->id, $this->penggantiTerlambat->id])->sort()->values()->all())
            ->and($ids('belum_diisi'))->toBe([$this->belumDiisi->id]);
    });

    it('sesi yang belum diisi dan sudah lewat menjadi belum diisi seiring waktu', function () {
        expect($this->supervisi->hitung($this->dari, $this->sampai, null, null)['belum_diisi'])->toBe(1);

        waktuUji(SENIN_UJI, '08:31:00'); // jam 2 berakhir 08:30
        expect($this->supervisi->hitung($this->dari, $this->sampai, null, null)['belum_diisi'])->toBe(2);
    });

    it('guru pengganti pada sesi belum diisi tetap dihitung belum diisi', function () {
        $this->belumDiisi->update(['guru_id_aktual' => $this->d['dewi']->id]);

        expect($this->supervisi->hitung($this->dari, $this->sampai, null, null))->toMatchArray(['belum_diisi' => 1, 'izin' => 0, 'pengganti' => 2]);
    });

    it('hari kemarin yang belum diisi langsung belum diisi', function () {
        sesiSupervisi($this->d, '2026-12-05', 'belum');

        expect($this->supervisi->hitung($this->dari, $this->sampai, null, null)['belum_diisi'])->toBe(2);
    });

    it('kategori dari SQL selalu sama dengan penghitungan per sesi', function () {
        sesiSupervisi($this->d, '2026-12-05', 'belum');
        waktuUji(SENIN_UJI, '08:31:00');

        foreach (array_keys(SupervisiSesi::KATEGORI) as $k) {
            foreach ($this->supervisi->halaman($this->dari, $this->sampai, null, null, $k)->items() as $sesi) {
                expect($this->supervisi->kategoriSesi($sesi))->toBe($k);
            }
        }
    });

    it('filter guru, kelas, dan rentang tanggal', function () {
        expect($this->supervisi->hitung($this->dari, $this->sampai, $this->d['dewi']->id, null))->toBe(['belum_diisi' => 0, 'izin' => 0, 'pengganti' => 2, 'terlambat' => 0, 'tepat_waktu' => 0])
            ->and($this->supervisi->hitung($this->dari, $this->sampai, null, $this->d['k2']->id))->toBe(['belum_diisi' => 0, 'izin' => 0, 'pengganti' => 0, 'terlambat' => 0, 'tepat_waktu' => 0])
            ->and($this->supervisi->hitung(Carbon::parse('2026-12-01'), Carbon::parse('2026-12-02'), null, null))->toBe(['belum_diisi' => 0, 'izin' => 0, 'pengganti' => 0, 'terlambat' => 1, 'tepat_waktu' => 1]);
    });
});

describe('hak akses', function () {
    it('Kepala Sekolah, Super Admin, dan Waka Kurikulum melihat seluruh kategori', function () {
        foreach ([$this->kepsek, akun(Peran::SuperAdmin), $this->wakaKur] as $user) {
            Livewire::actingAs($user)->test(KehadiranGuru::class)->assertSee('Supervisi mengajar')->assertSee('Terisi tepat waktu')->assertSee('Guru pengganti')->assertSee('Terisi terlambat');
        }
    });

    it('TU dan Waka Kesiswaan hanya melihat daftar belum diisi', function () {
        foreach ([$this->tu, $this->d['userWakaKes']] as $user) {
            $html = Livewire::actingAs($user)->test(KehadiranGuru::class)
                ->assertSee('Jam kosong')->assertDontSee('Terisi tepat waktu')
                ->set('kategori', 'tepat_waktu') // dipaksa dari klien: tetap belum diisi
                ->assertViewHas('sesi', fn ($s) => $s->total() === 1 && $s->first()->id === $this->belumDiisi->id)->html();
            expect($html)->not->toContain('Lihat jurnal');
        }
    });

    it('guru, wali kelas, siswa, orang tua, dan BK ditolak', function () {
        foreach ([$this->d['userBudi'], $this->d['userSiti'], $this->d['userAni'], $this->d['userOrtuAni'], akun(Peran::GuruBk)] as $user) {
            $this->actingAs($user)->get(route('supervisi'))->assertForbidden();
        }
        auth()->logout();
        $this->get(route('supervisi'))->assertRedirect(route('masuk'));
    });
});

describe('jurnal dan penugasan pengganti', function () {
    it('Kepala Sekolah membuka jurnal terkait', function () {
        JurnalMengajar::query()->updateOrCreate(['sesi_id' => $this->tepat->id], ['materi' => 'Persamaan kuadrat', 'kegiatan' => 'Diskusi']);

        Livewire::actingAs($this->kepsek)->test(KehadiranGuru::class)->set('dari', '2026-12-01')
            ->assertDontSee('Persamaan kuadrat')
            ->call('bukaJurnal', $this->tepat->id)->assertSee('Persamaan kuadrat')->assertSee('Diskusi')
            ->call('bukaJurnal', $this->tepat->id)->assertDontSee('Persamaan kuadrat');
    });

    it('TU tidak dapat membuka jurnal', function () {
        Livewire::actingAs($this->tu)->test(KehadiranGuru::class)->call('bukaJurnal', $this->tepat->id)->assertForbidden();
    });

    it('Waka Kurikulum dan TU menugaskan guru pengganti pada sesi belum selesai', function () {
        foreach ([$this->wakaKur, $this->tu] as $i => $user) {
            $pengganti = $i === 0 ? $this->d['dewi'] : $this->d['siti'];

            Livewire::actingAs($user)->test(KehadiranGuru::class)
                ->call('mulaiPengganti', $this->belumDiisi->id)->set('penggantiGuruId', (string) $pengganti->id)
                ->call('simpanPengganti')->assertHasNoErrors()->assertSee('Guru pengganti ditetapkan.');

            expect($this->belumDiisi->fresh()->guru_id_aktual)->toBe($pengganti->id);
        }
    });

    it('Waka Kesiswaan, Kepala Sekolah, dan guru tidak dapat menugaskan pengganti', function () {
        foreach ([$this->d['userWakaKes'], $this->kepsek] as $user) {
            Livewire::actingAs($user)->test(KehadiranGuru::class)->call('mulaiPengganti', $this->belumDiisi->id)->assertForbidden();
        }
    });

    it('menolak guru yang bentrok jam dan guru yang tidak ada', function () {
        // Dewi mengajar kelas lain pada jam 1 hari yang sama.
        $jadwalLain = JadwalPelajaran::query()->create(['kelas_id' => $this->d['k2']->id, 'mata_pelajaran_id' => $this->d['bio']->id, 'guru_id' => $this->d['dewi']->id, 'hari' => 1, 'jam_pelajaran_id' => $this->d['jam'][1]->id]);
        sesiSupervisi($this->d, '2026-12-07', 'belum', null, $jadwalLain);

        $h = Livewire::actingAs($this->wakaKur)->test(KehadiranGuru::class)->call('mulaiPengganti', $this->belumDiisi->id);
        $h->set('penggantiGuruId', (string) $this->d['dewi']->id)->call('simpanPengganti')->assertHasErrors(['penggantiGuruId']);
        $h->set('penggantiGuruId', '9999')->call('simpanPengganti')->assertHasErrors(['penggantiGuruId']);
        $h->set('penggantiGuruId', '')->call('simpanPengganti')->assertHasErrors(['penggantiGuruId']);

        expect($this->belumDiisi->fresh()->guru_id_aktual)->toBe($this->d['budi']->id);
    });

    it('tombol pengganti tidak muncul untuk sesi yang sudah selesai', function () {
        $html = Livewire::actingAs($this->wakaKur)->test(KehadiranGuru::class)->set('kategori', 'tepat_waktu')->html();

        expect($html)->not->toContain('Tugaskan pengganti');
    });
});

describe('halaman', function () {
    it('menyaring daftar menurut guru dan kategori', function () {
        Livewire::actingAs($this->kepsek)->test(KehadiranGuru::class)->set('dari', '2026-12-01')
            ->set('guruId', (string) $this->d['dewi']->id)
            ->assertViewHas('sesi', fn ($s) => $s->total() === 2)
            ->set('guruId', '')->set('kategori', 'terlambat')
            ->assertViewHas('sesi', fn ($s) => $s->total() === 1 && $s->first()->id === $this->terlambat->id);
    });

    it('rentang tanggal rusak tidak menyebabkan galat', function () {
        Livewire::actingAs($this->kepsek)->test(KehadiranGuru::class)->set('dari', 'ngawur')->assertOk();
    });

    it('menampilkan nama guru terjadwal pada sesi pengganti', function () {
        Livewire::actingAs($this->kepsek)->test(KehadiranGuru::class)->set('dari', '2026-12-01')->set('kategori', 'pengganti')
            ->assertSee('Dewi Lestari')->assertSee('menggantikan Budi Santoso');
    });
});
