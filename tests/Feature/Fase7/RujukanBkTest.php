<?php

use App\Actions\Bk\AjukanRujukanBk;
use App\Actions\Bk\BatalkanRujukanBk;
use App\Actions\Bk\PutuskanRujukanBk;
use App\Enums\Peran;
use App\Enums\StatusKasusBk;
use App\Enums\StatusRujukanBk;
use App\Livewire\Beranda;
use App\Livewire\Bk\DaftarSiswaBk;
use App\Livewire\Bk\RujukanMasuk;
use App\Livewire\Bk\RujukanSaya;
use App\Models\AuditLog;
use App\Models\CatatanBk;
use App\Models\Guru;
use App\Models\GuruMengajar;
use App\Models\PenugasanBk;
use App\Models\Rombel;
use App\Models\RujukanBk;
use App\Models\Siswa;
use App\Services\Bk\LingkupRujukan;
use Database\Seeders\PeranDanIzinSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

require_once __DIR__.'/DasarFase7.php';

beforeEach(function () {
    $this->seed(PeranDanIzinSeeder::class);
    $this->d = siapkanIzin();

    $this->bk = Guru::query()->create(['nama' => 'Bu BK Rujukan', 'nik' => '911']);
    $this->userBk = akun(Peran::Guru, $this->bk)->fresh();
    PenugasanBk::query()->create(['guru_id' => $this->bk->id, 'kelas_id' => $this->d['k1']->id, 'tahun_ajaran_id' => $this->d['ta']->id]);

    $this->bkLain = Guru::query()->create(['nama' => 'Bu BK Lain', 'nik' => '912']);
    $this->userBkLain = akun(Peran::Guru, $this->bkLain)->fresh();
    PenugasanBk::query()->create(['guru_id' => $this->bkLain->id, 'kelas_id' => $this->d['k2']->id, 'tahun_ajaran_id' => $this->d['ta']->id]);

    GuruMengajar::query()->create(['guru_id' => $this->d['budi']->id, 'kelas_id' => $this->d['k1']->id, 'mata_pelajaran_id' => $this->d['mtk']->id]);

    $this->ani = $this->d['siswa']['Ani'];
    $this->wali = $this->d['userSiti'];
    $this->ajukan = fn ($user, $siswa, array $data = []) => app(AjukanRujukanBk::class)->jalankan($user, $siswa, $data + [
        'jenis' => 'kedisiplinan', 'alasan' => 'Sering bolos pada jam terakhir.',
    ]);
});

describe('mengajukan', function () {
    it('wali kelas merujuk siswa kelasnya; audit tanpa isi alasan', function () {
        $r = ($this->ajukan)($this->wali, $this->ani);

        expect($r->status)->toBe(StatusRujukanBk::Baru)->and($r->kelas_id)->toBe($this->d['k1']->id)->and($r->pengirim_guru_id)->toBe($this->d['siti']->id);
        $audit = AuditLog::query()->where('aksi', 'bk.rujukan.ajukan')->first();
        expect(json_encode($audit->nilai_baru))->not->toContain('bolos');
    });

    it('guru pengajar di kelas itu juga dapat merujuk', function () {
        $r = ($this->ajukan)($this->d['userBudi'], $this->ani);

        expect($r->pengirim_guru_id)->toBe($this->d['budi']->id);
    });

    it('guru lain, siswa, dan orang tua ditolak; juga siswa di luar kelasnya', function () {
        $siswaK2 = Siswa::query()->create(['nama' => 'Siswa Kelas Dua', 'nisn' => '4444444444']);
        Rombel::query()->create(['kelas_id' => $this->d['k2']->id, 'siswa_id' => $siswaK2->id, 'tanggal_mulai' => '2026-07-13']);

        expect(fn () => ($this->ajukan)($this->d['userPiket'], $this->ani))->toThrow(AuthorizationException::class)
            ->and(fn () => ($this->ajukan)($this->d['userAni'], $this->ani))->toThrow(AuthorizationException::class)
            ->and(fn () => ($this->ajukan)($this->d['userOrtuAni'], $this->ani))->toThrow(AuthorizationException::class)
            ->and(fn () => ($this->ajukan)($this->wali, $siswaK2))->toThrow(AuthorizationException::class);
    });

    it('memvalidasi jenis dan alasan, dan menolak rujukan ganda yang masih menunggu', function () {
        $coba = fn (array $d) => fn () => ($this->ajukan)($this->wali, $this->ani, $d);

        expect($coba(['jenis' => 'ngawur']))->toThrow(ValidationException::class)
            ->and($coba(['alasan' => '  ']))->toThrow(ValidationException::class)
            ->and($coba(['alasan' => str_repeat('a', 2001)]))->toThrow(ValidationException::class);

        ($this->ajukan)($this->wali, $this->ani);
        expect($coba([]))->toThrow(ValidationException::class);
    });

    it('menarik rujukan yang belum diputuskan; hanya pengirim', function () {
        $r = ($this->ajukan)($this->wali, $this->ani);
        $batal = app(BatalkanRujukanBk::class);

        expect(fn () => $batal->jalankan($this->d['userBudi'], $r))->toThrow(AuthorizationException::class);
        $batal->jalankan($this->wali, $r);
        expect(RujukanBk::query()->count())->toBe(0);

        $r2 = ($this->ajukan)($this->wali, $this->ani);
        app(PutuskanRujukanBk::class)->terima($this->userBk, $r2);
        expect(fn () => $batal->jalankan($this->wali, $r2->fresh()))->toThrow(ValidationException::class);
    });
});

describe('memutuskan', function () {
    it('Guru BK menerima: dibuat kasus terbuka milik penerima dan rujukan tertaut', function () {
        $r = ($this->ajukan)($this->wali, $this->ani);
        app(PutuskanRujukanBk::class)->terima($this->userBk, $r);

        $r = $r->fresh();
        $catatan = CatatanBk::query()->find($r->catatan_bk_id);
        expect($r->status)->toBe(StatusRujukanBk::Diterima)->and($r->diputuskan_oleh_guru_id)->toBe($this->bk->id)->and($r->diputuskan_pada)->not->toBeNull()
            ->and($catatan->guru_bk_id)->toBe($this->bk->id)->and($catatan->status)->toBe(StatusKasusBk::Terbuka)
            ->and($catatan->isi)->toContain('Siti')->toContain('Sering bolos')->and($catatan->jenis->value)->toBe('kedisiplinan');
        expect(AuditLog::query()->where('aksi', 'bk.rujukan.terima')->exists())->toBeTrue();
    });

    it('Guru BK menolak dengan alasan wajib', function () {
        $r = ($this->ajukan)($this->wali, $this->ani);
        $aksi = app(PutuskanRujukanBk::class);

        expect(fn () => $aksi->tolak($this->userBk, $r, '  '))->toThrow(ValidationException::class);
        $aksi->tolak($this->userBk, $r, 'Sudah ditangani wali kelas.');

        expect($r->fresh()->status)->toBe(StatusRujukanBk::Ditolak)->and($r->fresh()->alasan_penolakan)->toBe('Sudah ditangani wali kelas.')
            ->and(CatatanBk::query()->count())->toBe(0);
    });

    it('rujukan yang sudah diputuskan tidak dapat diputuskan lagi', function () {
        $r = ($this->ajukan)($this->wali, $this->ani);
        $aksi = app(PutuskanRujukanBk::class);
        $aksi->terima($this->userBk, $r);

        expect(fn () => $aksi->terima($this->userBk, $r->fresh()))->toThrow(ValidationException::class)
            ->and(fn () => $aksi->tolak($this->userBk, $r->fresh(), 'x'))->toThrow(ValidationException::class)
            ->and(CatatanBk::query()->count())->toBe(1);
    });

    it('hanya Guru BK kelas itu yang berhak; wali kelas, BK kelas lain, dan Kepala Sekolah ditolak', function () {
        $r = ($this->ajukan)($this->wali, $this->ani);
        $aksi = app(PutuskanRujukanBk::class);

        expect(fn () => $aksi->terima($this->userBkLain, $r))->toThrow(AuthorizationException::class)
            ->and(fn () => $aksi->terima($this->wali, $r))->toThrow(AuthorizationException::class)
            ->and(fn () => $aksi->tolak(akun(Peran::KepalaSekolah), $r, 'x'))->toThrow(AuthorizationException::class)
            ->and($r->fresh()->status)->toBe(StatusRujukanBk::Baru);
    });
});

describe('halaman dan menu', function () {
    it('pengirim mengirim lewat formulir dan melihat statusnya', function () {
        Livewire::actingAs($this->wali)->test(RujukanSaya::class)
            ->set('kelasId', (string) $this->d['k1']->id)->set('siswaId', (string) $this->ani->id)->set('alasan', 'Murung dan sering menyendiri.')
            ->call('kirim')->assertHasNoErrors()->assertSee('Menunggu BK')->assertSee('Murung');

        expect(RujukanBk::query()->count())->toBe(1);
    });

    it('formulir menampilkan galat bila siswa belum dipilih atau alasan kosong', function () {
        Livewire::actingAs($this->wali)->test(RujukanSaya::class)->call('kirim')->assertHasErrors('siswaId')
            ->set('kelasId', (string) $this->d['k1']->id)->set('siswaId', (string) $this->ani->id)->call('kirim')->assertHasErrors('alasan');
    });

    it('guru tanpa kelas tidak dapat membuka halaman rujukan', function () {
        $this->actingAs($this->userBkLain)->get(route('rujukan'))->assertForbidden();
        $this->actingAs($this->wali)->get(route('rujukan'))->assertOk();
    });

    it('Guru BK menerima dan menolak lewat halaman rujukan masuk', function () {
        $a = ($this->ajukan)($this->wali, $this->ani);
        $b = ($this->ajukan)($this->d['userBudi'], $this->d['siswa']['Budi']);

        $h = Livewire::actingAs($this->userBk)->test(RujukanMasuk::class)->assertSee('Sering bolos')->assertSee('Menunggu keputusan (2)');
        $h->call('terima', $a->id)->assertSee('Menunggu keputusan (1)');
        $h->call('mulaiTolak', $b->id)->call('tolak')->assertHasErrors('alasan_penolakan');
        $h->set('alasanTolak', 'Belum perlu BK.')->call('tolak')->assertHasNoErrors();

        expect($a->fresh()->status)->toBe(StatusRujukanBk::Diterima)->and($b->fresh()->status)->toBe(StatusRujukanBk::Ditolak);
    });

    it('rujukan kelas lain tidak dapat dibuka walau id ditebak; non-BK ditolak', function () {
        $r = ($this->ajukan)($this->wali, $this->ani);

        Livewire::actingAs($this->userBkLain)->test(RujukanMasuk::class)->call('terima', $r->id)->assertNotFound();
        $this->actingAs($this->wali)->get(route('bk.rujukan'))->assertForbidden();
        $this->actingAs(akun(Peran::KepalaSekolah))->get(route('bk.rujukan'))->assertForbidden();
        $this->actingAs($this->userBkLain)->get(route('bk.rujukan'))->assertOk();
    });

    it('penerima hanya menghitung rujukan kelasnya', function () {
        ($this->ajukan)($this->wali, $this->ani);
        $lingkup = app(LingkupRujukan::class);

        expect($lingkup->jumlahBaru($this->userBk))->toBe(1)->and($lingkup->jumlahBaru($this->userBkLain))->toBe(0)->and($lingkup->jumlahBaru($this->wali))->toBe(0);
    });

    it('menu: pengirim melihat Rujuk siswa ke BK, BK melihat angka rujukan baru', function () {
        ($this->ajukan)($this->wali, $this->ani);

        Livewire::actingAs($this->wali)->test(Beranda::class)->assertSee('Rujuk siswa ke BK');
        Livewire::actingAs($this->userBk)->test(Beranda::class)->assertSee('1 rujukan baru');
        Livewire::actingAs($this->userBkLain)->test(Beranda::class)->assertDontSee('rujukan baru')->assertDontSee('Rujuk siswa ke BK');
        Livewire::actingAs($this->d['userAni'])->test(Beranda::class)->assertDontSee('Rujuk siswa ke BK');
    });

    it('halaman BK menampilkan tautan rujukan masuk hanya bagi penerima', function () {
        ($this->ajukan)($this->wali, $this->ani);

        Livewire::actingAs($this->userBk)->test(DaftarSiswaBk::class)->assertSee('Rujukan masuk')->assertSee('1 baru');
        Livewire::actingAs(akun(Peran::KepalaSekolah))->test(DaftarSiswaBk::class)->assertDontSee('Rujukan masuk');
    });
});
