<?php

use App\Actions\Bk\HapusCatatanBk;
use App\Actions\Bk\SimpanCatatanBk;
use App\Enums\Peran;
use App\Livewire\Beranda;
use App\Livewire\Bk\CatatanSiswa;
use App\Livewire\Bk\DaftarSiswaBk;
use App\Models\AuditLog;
use App\Models\CatatanBk;
use App\Models\Guru;
use App\Models\PenugasanBk;
use App\Models\Rombel;
use App\Models\Siswa;
use App\Services\Bk\PolaKetidakhadiran;
use App\Services\PengaturanSekolah;
use Database\Seeders\PeranDanIzinSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

require_once __DIR__.'/DasarFase7.php';

function guruBk(array $d, string $nama, string $nik, array $kelas): array
{
    $guru = Guru::query()->create(['nama' => $nama, 'nik' => $nik]);
    $user = akun(Peran::Guru, $guru);
    foreach ($kelas as $k) {
        PenugasanBk::query()->create(['guru_id' => $guru->id, 'kelas_id' => $k->id, 'tahun_ajaran_id' => $d['ta']->id]);
    }

    return [$guru, $user->fresh()];
}

beforeEach(function () {
    $this->seed(PeranDanIzinSeeder::class);
    $this->d = siapkanIzin();
    [$this->bk1, $this->userBk1] = guruBk($this->d, 'Bu BK Satu', '901', [$this->d['k1']]);
    [$this->bk2, $this->userBk2] = guruBk($this->d, 'Bu BK Dua', '902', [$this->d['k2']]);
    [$this->bk3, $this->userBk3] = guruBk($this->d, 'Pak BK Tiga', '903', [$this->d['k1']]);

    $this->siswaK2 = Siswa::query()->create(['nama' => 'Siswa Kelas Dua', 'nisn' => '3333333333']);
    Rombel::query()->create(['kelas_id' => $this->d['k2']->id, 'siswa_id' => $this->siswaK2->id, 'tanggal_mulai' => '2026-07-13']);

    // Ani alpa 3 hari (bermasalah); Budi hadir semua.
    isiHari($this->d, '2026-12-01', ['Ani' => 'alpa']);
    isiHari($this->d, '2026-12-02', ['Ani' => 'alpa', 'Citra' => 'sakit']);
    isiHari($this->d, '2026-12-03', ['Ani' => 'alpa']);

    $this->kepsek = akun(Peran::KepalaSekolah);
    $this->ani = $this->d['siswa']['Ani'];
    $this->simpan = fn ($user, $siswa, array $data = [], $catatan = null) => app(SimpanCatatanBk::class)->jalankan($user, $siswa, $data + [
        'jenis' => 'belajar', 'isi' => 'Sering terlambat karena antar adik.', 'tindak_lanjut' => 'Panggil orang tua.', 'tanggal' => '2026-12-05',
    ], $catatan);
});

afterEach(fn () => Carbon::setTestNow());

describe('pola ketidakhadiran', function () {
    it('menghitung hari dan jam alpa, kehadiran, dan menandai yang bermasalah', function () {
        $pola = app(PolaKetidakhadiran::class)->untukKelas([$this->d['k1']->id], Carbon::parse('2026-11-08'), Carbon::parse('2026-12-07'));
        $ani = $pola->firstWhere('nama', 'Ani');
        $budi = $pola->firstWhere('nama', 'Budi');
        $citra = $pola->firstWhere('nama', 'Citra');

        expect($ani)->toMatchArray(['hari_alpa' => 3, 'jam_alpa' => 3, 'total' => 3, 'persen' => 0.0, 'bermasalah' => true])
            ->and($budi)->toMatchArray(['hari_alpa' => 0, 'persen' => 100.0, 'bermasalah' => false])
            ->and($citra)->toMatchArray(['hari_berizin' => 1, 'persen' => 66.7, 'bermasalah' => true]) // 2 dari 3 jam hadir < 80%
            ->and($pola->first()['nama'])->toBe('Ani'); // bermasalah dengan alpa terbanyak lebih dulu
    });

    it('ambang alpa mengikuti pengaturan', function () {
        app(PengaturanSekolah::class)->simpan('presensi.ambang_alpa', '4');
        $pola = app(PolaKetidakhadiran::class)->untukKelas([$this->d['k1']->id], Carbon::parse('2026-11-08'), Carbon::parse('2026-12-07'));

        expect($pola->firstWhere('nama', 'Ani')['bermasalah'])->toBeTrue(); // tetap: persen 0 < 80
        expect($pola->firstWhere('nama', 'Eka')['bermasalah'])->toBeFalse();
    });

    it('siswa tanpa data presensi tidak dianggap bermasalah', function () {
        $pola = app(PolaKetidakhadiran::class)->untukKelas([$this->d['k2']->id], Carbon::parse('2026-11-08'), Carbon::parse('2026-12-07'));

        expect($pola)->toHaveCount(1)->and($pola[0]['persen'])->toBeNull()->and($pola[0]['bermasalah'])->toBeFalse();
    });
});

describe('daftar siswa', function () {
    it('Guru BK melihat siswa bermasalah pada kelas penugasannya saja', function () {
        Livewire::actingAs($this->userBk1)->test(DaftarSiswaBk::class)
            ->assertSee('Ani')->assertSee('Perlu perhatian')->assertSee('X E-1')->assertDontSee('Siswa Kelas Dua')->assertDontSee('X E-2')
            ->set('hanyaBermasalah', false)->assertSee('Eka');

        Livewire::actingAs($this->userBk2)->test(DaftarSiswaBk::class)->assertSee('X E-2')->assertDontSee('Ani')->assertSee('Tidak ada siswa yang memenuhi kriteria.');
    });

    it('menghitung catatan yang dapat dilihat saja', function () {
        ($this->simpan)($this->userBk1, $this->ani);
        ($this->simpan)($this->userBk3, $this->ani);

        Livewire::actingAs($this->userBk1)->test(DaftarSiswaBk::class)->assertViewHas('catatan', fn ($c) => $c[$this->ani->id] === 1);
        Livewire::actingAs($this->kepsek)->test(DaftarSiswaBk::class)->assertViewHas('catatan', fn ($c) => $c[$this->ani->id] === 2);
    });

    it('Kepala Sekolah melihat semua kelas dalam mode baca', function () {
        Livewire::actingAs($this->kepsek)->test(DaftarSiswaBk::class)->assertSee('hanya baca')->assertSee('Ani');
    });

    it('akun lain ditolak', function () {
        foreach ([akun(Peran::SuperAdmin), akun(Peran::AdminTu), $this->d['userSiti'], $this->d['userBudi'], $this->d['userWakaKes'], $this->d['userAni'], $this->d['userOrtuAni'], akun(Peran::GuruBk)] as $user) {
            $this->actingAs($user)->get(route('bk'))->assertForbidden();
            $this->actingAs($user)->get(route('bk.siswa', $this->ani))->assertForbidden();
        }
    });
});

describe('catatan', function () {
    it('Guru BK menulis catatan untuk siswa kelas penugasannya, tercatat di audit tanpa isi', function () {
        $c = ($this->simpan)($this->userBk1, $this->ani);

        expect($c->guru_bk_id)->toBe($this->bk1->id)->and($c->jenis->value)->toBe('belajar')->and($c->tanggal->toDateString())->toBe('2026-12-05');

        $audit = AuditLog::query()->where('aksi', 'bk.catatan.buat')->first();
        expect($audit->user_id)->toBe($this->userBk1->id)->and(json_encode($audit->nilai_baru))->not->toContain('antar adik');
    });

    it('tidak dapat menulis untuk siswa di luar kelas penugasan', function () {
        expect(fn () => ($this->simpan)($this->userBk1, $this->siswaK2))->toThrow(AuthorizationException::class)
            ->and(fn () => ($this->simpan)($this->userBk2, $this->ani))->toThrow(AuthorizationException::class)
            ->and(fn () => ($this->simpan)($this->kepsek, $this->ani))->toThrow(AuthorizationException::class)
            ->and(fn () => ($this->simpan)($this->d['userSiti'], $this->ani))->toThrow(AuthorizationException::class);
    });

    it('memvalidasi jenis, isi, tindak lanjut, dan tanggal', function () {
        $coba = fn (array $d) => fn () => ($this->simpan)($this->userBk1, $this->ani, $d);

        expect($coba(['jenis' => 'ngawur']))->toThrow(ValidationException::class, 'Pilih jenis')
            ->and($coba(['isi' => '  ']))->toThrow(ValidationException::class, 'wajib')
            ->and($coba(['isi' => str_repeat('x', 5001)]))->toThrow(ValidationException::class, '5000')
            ->and($coba(['tindak_lanjut' => str_repeat('x', 2001)]))->toThrow(ValidationException::class, '2000')
            ->and($coba(['tanggal' => '2026-12-31']))->toThrow(ValidationException::class, 'masa depan')
            ->and($coba(['tanggal' => 'bukan tanggal']))->toThrow(ValidationException::class, 'tidak valid');
    });

    it('catatan hanya terbaca penulisnya dan Kepala Sekolah', function () {
        $c = ($this->simpan)($this->userBk1, $this->ani, ['isi' => 'Rahasia keluarga Ani.']);

        Livewire::actingAs($this->userBk1)->test(CatatanSiswa::class, ['siswa' => $this->ani])->assertSee('Rahasia keluarga Ani.');
        Livewire::actingAs($this->kepsek)->test(CatatanSiswa::class, ['siswa' => $this->ani])->assertSee('Rahasia keluarga Ani.')->assertDontSee('Catatan baru');
        // BK lain di kelas yang sama tidak membacanya.
        Livewire::actingAs($this->userBk3)->test(CatatanSiswa::class, ['siswa' => $this->ani])->assertDontSee('Rahasia keluarga Ani.')->assertSee('Belum ada catatan.');

        expect($this->userBk1->can('lihat', $c))->toBeTrue()->and($this->kepsek->can('lihat', $c))->toBeTrue()
            ->and($this->userBk3->can('lihat', $c))->toBeFalse()->and(akun(Peran::SuperAdmin)->can('lihat', $c))->toBeFalse()
            ->and(akun(Peran::AdminTu)->can('lihat', $c))->toBeFalse()->and($this->d['userSiti']->can('lihat', $c))->toBeFalse();
    });

    it('Kepala Sekolah tidak dapat mengubah atau menghapus; tindakannya membaca tercatat', function () {
        $c = ($this->simpan)($this->userBk1, $this->ani);

        expect(fn () => app(HapusCatatanBk::class)->jalankan($this->kepsek, $c))->toThrow(AuthorizationException::class)
            ->and(fn () => ($this->simpan)($this->kepsek, $this->ani, [], $c))->toThrow(AuthorizationException::class);

        Livewire::actingAs($this->kepsek)->test(CatatanSiswa::class, ['siswa' => $this->ani]);
        $log = AuditLog::query()->where('aksi', 'bk.lihat')->first();
        expect($log)->not->toBeNull()->and($log->user_id)->toBe($this->kepsek->id);
    });

    it('BK lain tidak dapat mengubah atau menghapus catatan orang lain', function () {
        $c = ($this->simpan)($this->userBk1, $this->ani);

        expect(fn () => ($this->simpan)($this->userBk3, $this->ani, ['isi' => 'ditimpa'], $c))->toThrow(AuthorizationException::class)
            ->and(fn () => app(HapusCatatanBk::class)->jalankan($this->userBk3, $c))->toThrow(AuthorizationException::class);

        Livewire::actingAs($this->userBk3)->test(CatatanSiswa::class, ['siswa' => $this->ani])->call('ubah', $c->id)->assertForbidden();
        expect($c->fresh()->isi)->toContain('antar adik');
    });

    it('penulis mengubah dan menghapus lewat halaman', function () {
        $c = ($this->simpan)($this->userBk1, $this->ani);

        Livewire::actingAs($this->userBk1)->test(CatatanSiswa::class, ['siswa' => $this->ani])
            ->call('ubah', $c->id)->assertSet('isi', $c->isi)
            ->set('isi', 'Sudah membaik setelah konseling.')->call('simpan')->assertHasNoErrors()->assertSee('Sudah membaik setelah konseling.')
            ->call('hapus', $c->id)->assertSee('Catatan dihapus.');

        expect(CatatanBk::count())->toBe(0)
            ->and(AuditLog::query()->whereIn('aksi', ['bk.catatan.ubah', 'bk.catatan.hapus'])->count())->toBe(2);
    });

    it('menulis lewat formulir dan menampilkan galat validasi', function () {
        $h = Livewire::actingAs($this->userBk1)->test(CatatanSiswa::class, ['siswa' => $this->ani]);

        $h->set('isi', '')->call('simpan')->assertHasErrors(['isi']);
        $h->set('jenis', 'karier')->set('isi', 'Minat ke bidang kesehatan.')->call('simpan')->assertHasNoErrors()->assertSee('Minat ke bidang kesehatan.')->assertSee('Karier');
    });

    it('isi catatan tidak dapat menyisipkan HTML', function () {
        ($this->simpan)($this->userBk1, $this->ani, ['isi' => '<script>alert(1)</script>']);

        Livewire::actingAs($this->userBk1)->test(CatatanSiswa::class, ['siswa' => $this->ani])->assertDontSeeHtml('<script>alert(1)</script>')->assertSee('&lt;script&gt;', false);
    });

    it('siswa di luar kelas penugasan tidak dapat dibuka walau id ditebak', function () {
        $this->actingAs($this->userBk1)->get(route('bk.siswa', $this->siswaK2))->assertForbidden();
    });
});

describe('menu', function () {
    it('Beranda menampilkan Bimbingan konseling hanya untuk Guru BK dan Kepala Sekolah', function () {
        Livewire::actingAs($this->userBk1)->test(Beranda::class)->assertSee('Bimbingan konseling');
        Livewire::actingAs($this->kepsek)->test(Beranda::class)->assertSee('Bimbingan konseling');
        Livewire::actingAs($this->d['userBudi'])->test(Beranda::class)->assertDontSee('Bimbingan konseling');
        Livewire::actingAs(akun(Peran::SuperAdmin))->test(Beranda::class)->assertDontSee('Bimbingan konseling');
    });
});
