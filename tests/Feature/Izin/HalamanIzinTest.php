<?php

use App\Actions\Izin\AjukanIzinHarian;
use App\Actions\Izin\AjukanIzinPerJam;
use App\Actions\Izin\PutuskanIzin;
use App\Enums\JenisIzin;
use App\Enums\Peran;
use App\Enums\StatusIzin;
use App\Filament\Resources\PengajuanIzins\Pages\ManagePengajuanIzins;
use App\Filament\Resources\PengajuanIzins\PengajuanIzinResource;
use App\Livewire\Izin\DetailIzin;
use App\Livewire\Izin\FormIzinHarian;
use App\Livewire\Izin\FormIzinPerJam;
use App\Livewire\Izin\IzinSaya;
use App\Livewire\Izin\Persetujuan;
use App\Models\Guru;
use App\Models\OrangTua;
use App\Models\PengajuanIzin;
use App\Models\WaliKelas;
use App\Services\Izin\AntreanPersetujuan;
use Database\Seeders\PeranDanIzinSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Livewire\Livewire;

require_once __DIR__.'/DasarIzin.php';

beforeEach(function () {
    Storage::fake('local');
    $this->seed(PeranDanIzinSeeder::class);
    $this->d = siapkanIzin();
    $this->harian = fn (JenisIzin $j = JenisIzin::Sakit, ?string $lampiran = null) => app(AjukanIzinHarian::class)
        ->jalankan($this->d['userOrtuAni'], $this->d['siswa']['Ani'], $j, SENIN_UJI, SENIN_UJI, 'Demam tinggi', $lampiran);
    $this->perJam = fn (?array $jadwal = null) => app(AjukanIzinPerJam::class)
        ->jalankan($this->d['userAni'], $this->d['siswa']['Ani'], SENIN_UJI, $jadwal ?? [$this->d['jadwal']->id, $this->d['jadwal2']->id], 'Latihan lomba');
});

afterEach(fn () => Carbon::setTestNow());

/**
 * Berkas uji NYATA di disk (bukan Testing\File, yang melaporkan tipe dari namanya): aplikasi
 * memeriksa tipe dari ISI berkas, sehingga uji harus memakai isi sungguhan.
 */
function berkasNyata(string $nama, string $isi): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'izin');
    file_put_contents($path, $isi);

    return new UploadedFile($path, $nama, null, null, true);
}

function berkasPng(string $nama = 'surat.png'): UploadedFile
{
    return berkasNyata($nama, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='));
}

function berkasPdf(string $nama = 'surat.pdf', int $kb = 10): UploadedFile
{
    return berkasNyata($nama, str_pad('%PDF-1.4 contoh', $kb * 1024, ' '));
}

describe('daftar izin', function () {
    it('orang tua melihat izin anaknya dan tombol ajukan izin harian', function () {
        ($this->harian)();

        $this->actingAs($this->d['userOrtuAni'])->get(route('izin'))
            ->assertOk()->assertSee('Izin anak')->assertSee('Ani')->assertSee('Ajukan izin harian')->assertSee('Sakit')->assertSee('Diajukan');
    });

    it('siswa melihat izinnya sendiri dan tombol izin per jam', function () {
        ($this->perJam)();

        $this->actingAs($this->d['userAni'])->get(route('izin'))
            ->assertOk()->assertSee('Izin saya')->assertSee('Ajukan izin tidak mengikuti pelajaran')->assertSee('jam ke-1, 2');
    });

    it('tidak menampilkan izin anak lain', function () {
        ($this->harian)();

        $this->actingAs($this->d['userOrtuBudi'])->get(route('izin'))->assertOk()->assertDontSee('Demam tinggi')->assertSee('Budi');
    });

    it('guru, wali kelas, dan akun tanpa data siswa ditolak', function () {
        foreach ([$this->d['userBudi'], $this->d['userSiti'], akun(Peran::OrangTua), akun(Peran::Siswa)] as $user) {
            $this->actingAs($user)->get(route('izin'))->assertForbidden();
        }
        auth()->logout();
        $this->get(route('izin'))->assertRedirect(route('masuk'));
    });

    it('pemohon membatalkan pengajuan dari daftar', function () {
        $izin = ($this->harian)();

        Livewire::actingAs($this->d['userOrtuAni'])->test(IzinSaya::class)->call('batalkan', $izin->id)->assertSee('Pengajuan dibatalkan');

        expect($izin->refresh()->status)->toBe(StatusIzin::Dibatalkan);
    });

    it('tidak dapat membatalkan pengajuan milik siswa lain lewat manipulasi permintaan', function () {
        $milikBudi = app(AjukanIzinHarian::class)->jalankan($this->d['userOrtuBudi'], $this->d['siswa']['Budi'], JenisIzin::Sakit, SENIN_UJI, SENIN_UJI, 'Flu');

        Livewire::actingAs($this->d['userOrtuAni'])->test(IzinSaya::class)->call('batalkan', $milikBudi->id)->assertNotFound();

        expect($milikBudi->refresh()->status)->toBe(StatusIzin::Diajukan);
    });

    it('orang tua dengan dua anak dapat berganti anak', function () {
        OrangTua::query()->create(['siswa_id' => $this->d['siswa']['Citra']->id, 'user_id' => $this->d['userOrtuAni']->id, 'hubungan' => 'ayah', 'nama' => 'Ayah Citra']);

        Livewire::actingAs($this->d['userOrtuAni'])->test(IzinSaya::class)->assertSee('Ani')->assertSee('Citra')
            ->set('siswaId', $this->d['siswa']['Citra']->id)->assertSet('siswaId', $this->d['siswa']['Citra']->id);
    });
});

describe('formulir izin harian', function () {
    it('mengirim tanpa lampiran', function () {
        Livewire::actingAs($this->d['userOrtuAni'])->test(FormIzinHarian::class)
            ->set('jenis', 'izin')->set('alasan', 'Acara keluarga')->set('tanggalMulai', SENIN_UJI)->set('tanggalSelesai', SENIN_UJI)
            ->call('kirim')->assertHasNoErrors();

        expect(PengajuanIzin::query()->first()->lampiran)->toBeNull();
    });

    it('aturan lampiran: foto JPG/PNG atau PDF, maksimal 3 MB, tipe dari isi berkas', function () {
        $periksa = fn (UploadedFile $berkas) => Validator::make(['lampiran' => $berkas], ['lampiran' => FormIzinHarian::ATURAN_LAMPIRAN])->passes();

        expect($periksa(berkasPng()))->toBeTrue()
            ->and($periksa(berkasPdf('ok.pdf', 2500)))->toBeTrue()
            ->and($periksa(berkasPdf('besar.pdf', 4000)))->toBeFalse() // > 3 MB
            ->and($periksa(berkasNyata('skrip.exe', "MZ\x90\x00biner")))->toBeFalse()
            ->and($periksa(berkasNyata('catatan.txt', 'teks biasa')))->toBeFalse()
            // Isi skrip yang diberi nama .png tetap ditolak karena tipe dibaca dari isi.
            ->and($periksa(berkasNyata('foto.png', '<?php echo 1;')))->toBeFalse();
    });

    it('lampiran bersifat opsional', function () {
        expect(Validator::make(['lampiran' => null], ['lampiran' => FormIzinHarian::ATURAN_LAMPIRAN])->passes())->toBeTrue();
    });

    it('menampilkan pesan untuk tanggal terlalu lampau', function () {
        Livewire::actingAs($this->d['userOrtuAni'])->test(FormIzinHarian::class)
            ->set('alasan', 'Sakit')->set('tanggalMulai', '2026-11-01')->set('tanggalSelesai', '2026-11-01')
            ->call('kirim')->assertHasErrors(['tanggalMulai']);
    });

    it('hanya untuk orang tua yang terhubung dengan siswa', function () {
        Livewire::actingAs($this->d['userAni'])->test(FormIzinHarian::class)->assertForbidden();
        Livewire::actingAs($this->d['userBudi'])->test(FormIzinHarian::class)->assertForbidden();
        Livewire::actingAs(akun(Peran::OrangTua))->test(FormIzinHarian::class)->assertForbidden();
    });
});

describe('lampiran izin', function () {
    beforeEach(function () {
        Storage::disk('local')->put('izin/bukti.pdf', '%PDF-1.4 isi contoh');
        $this->izin = ($this->harian)(JenisIzin::Sakit, 'izin/bukti.pdf');
    });

    it('pemilik dan wali kelas dapat mengunduh dengan header keamanan', function () {
        foreach ([$this->d['userOrtuAni'], $this->d['userSiti'], akun(Peran::KepalaSekolah)] as $user) {
            $this->actingAs($user)->get(route('izin.lampiran', $this->izin))
                ->assertOk()
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('Content-Type', 'application/pdf');
        }
    });

    it('orang tua lain, guru yang tidak berkepentingan, dan tamu tidak dapat mengunduh', function () {
        foreach ([$this->d['userOrtuBudi'], $this->d['userBudiSiswa'], $this->d['userDewi']] as $user) {
            $this->actingAs($user)->get(route('izin.lampiran', $this->izin))->assertForbidden();
        }
        auth()->logout();
        $this->get(route('izin.lampiran', $this->izin))->assertRedirect(route('masuk'));
    });

    it('mengembalikan 404 bila pengajuan tidak punya lampiran atau berkas hilang', function () {
        $tanpa = app(AjukanIzinHarian::class)->jalankan($this->d['userOrtuBudi'], $this->d['siswa']['Budi'], JenisIzin::Izin, SENIN_UJI, SENIN_UJI, 'Keluarga');
        $this->actingAs($this->d['userOrtuBudi'])->get(route('izin.lampiran', $tanpa))->assertNotFound();

        Storage::disk('local')->delete('izin/bukti.pdf');
        $this->actingAs($this->d['userOrtuAni'])->get(route('izin.lampiran', $this->izin))->assertNotFound();
    });

    it('tidak dapat diakses lewat URL langsung ke disk', function () {
        expect(file_exists(public_path('izin/bukti.pdf')))->toBeFalse()
            ->and(config('filesystems.disks.local.root'))->not->toStartWith(public_path());
    });
});

describe('formulir izin per jam', function () {
    it('menampilkan pelajaran kelas siswa pada tanggal terpilih', function () {
        Livewire::actingAs($this->d['userAni'])->test(FormIzinPerJam::class)
            ->assertSee('Jam ke-1')->assertSee('Matematika')->assertSee('Budi Santoso')->assertSee('Jam ke-2')->assertSee('Biologi');
    });

    it('siswa mengirim pengajuan untuk jam terpilih', function () {
        Livewire::actingAs($this->d['userAni'])->test(FormIzinPerJam::class)
            ->set('jadwal', [$this->d['jadwal']->id, $this->d['jadwal2']->id])->set('alasan', 'Latihan lomba')
            ->call('kirim')->assertHasNoErrors()->assertRedirect();

        $izin = PengajuanIzin::query()->firstOrFail();
        expect($izin->jam)->toHaveCount(2)->and($izin->jenis)->toBe(JenisIzin::PerJam);
    });

    it('menampilkan error bila tidak memilih jam atau alasan kosong', function () {
        $t = Livewire::actingAs($this->d['userAni'])->test(FormIzinPerJam::class);

        $t->set('alasan', 'x')->call('kirim')->assertHasErrors(['jadwal']);
        $t->set('jadwal', [$this->d['jadwal']->id])->set('alasan', '')->call('kirim')->assertHasErrors(['alasan']);
    });

    it('jam yang sudah diajukan ditandai dan tidak dapat dipilih lagi', function () {
        ($this->perJam)([$this->d['jadwal']->id]);

        Livewire::actingAs($this->d['userAni'])->test(FormIzinPerJam::class)->assertSee('Sudah diajukan');
    });

    it('mengganti tanggal mengosongkan pilihan dan menampilkan jadwal hari itu', function () {
        Livewire::actingAs($this->d['userAni'])->test(FormIzinPerJam::class)
            ->set('jadwal', [$this->d['jadwal']->id])
            ->set('tanggal', '2026-12-08') // Selasa: tidak ada jadwal
            ->assertSet('jadwal', [])->assertSee('Tidak ada pelajaran pada tanggal ini');
    });

    it('hanya untuk siswa', function () {
        Livewire::actingAs($this->d['userOrtuAni'])->test(FormIzinPerJam::class)->assertForbidden();
        Livewire::actingAs($this->d['userBudi'])->test(FormIzinPerJam::class)->assertForbidden();
    });
});

describe('detail izin', function () {
    it('pemilik melihat status dan keputusan', function () {
        $izin = ($this->harian)();
        app(PutuskanIzin::class)->harian($this->d['userSiti'], $izin, false, 'Surat belum lengkap');

        $this->actingAs($this->d['userOrtuAni'])->get(route('izin.detail', $izin))
            ->assertOk()->assertSee('Ditolak')->assertSee('Surat belum lengkap')->assertSee('Wali kelas')->assertSee('Demam tinggi');
    });

    it('izin per jam menampilkan status tiap jam', function () {
        $izin = ($this->perJam)();
        app(PutuskanIzin::class)->jam($this->d['userBudi'], $izin->jam()->where('jadwal_pelajaran_id', $this->d['jadwal']->id)->first(), false, 'Ada ulangan');

        $this->actingAs($this->d['userAni'])->get(route('izin.detail', $izin))
            ->assertOk()->assertSee('Jam ke-1')->assertSee('Ada ulangan')->assertSee('Ditolak')->assertSee('Menunggu');
    });

    it('orang lain tidak dapat membuka detail', function () {
        $izin = ($this->harian)();

        $this->actingAs($this->d['userOrtuBudi'])->get(route('izin.detail', $izin))->assertForbidden();
        $this->actingAs($this->d['userDewi'])->get(route('izin.detail', $izin))->assertForbidden();
    });

    it('pemilik membatalkan dari halaman detail', function () {
        $izin = ($this->harian)();

        Livewire::actingAs($this->d['userOrtuAni'])->test(DetailIzin::class, ['izin' => $izin])->call('batalkan');

        expect($izin->refresh()->status)->toBe(StatusIzin::Dibatalkan);
    });
});

describe('kotak masuk persetujuan', function () {
    it('wali kelas menyetujui izin harian dari kotak masuk', function () {
        $izin = ($this->harian)();

        Livewire::actingAs($this->d['userSiti'])->test(Persetujuan::class)
            ->assertSee('Izin harian (1)')->assertSee('Ani')->assertSee('Demam tinggi')
            ->call('setujui', 'harian-'.$izin->id)->assertSee('Persetujuan disimpan')->assertSee('Tidak ada pengajuan yang menunggu');

        expect($izin->refresh()->status)->toBe(StatusIzin::Disetujui);
    });

    it('menolak memerlukan catatan', function () {
        $izin = ($this->harian)();

        $t = Livewire::actingAs($this->d['userSiti'])->test(Persetujuan::class)->call('mulaiTolak', 'harian-'.$izin->id);
        $t->set('catatan', '')->call('tolak')->assertHasErrors(['catatan']);
        expect($izin->refresh()->status)->toBe(StatusIzin::Diajukan);

        $t->set('catatan', 'Tidak ada surat')->call('tolak')->assertHasNoErrors()->assertSee('Penolakan disimpan');
        expect($izin->refresh()->status)->toBe(StatusIzin::Ditolak);
    });

    it('wali kelas lain tidak melihat izin kelas ini', function () {
        ($this->harian)();
        $waliLain = Guru::query()->create(['nama' => 'Wali X E-2', 'nik' => '901']);
        WaliKelas::query()->create(['guru_id' => $waliLain->id, 'kelas_id' => $this->d['k2']->id, 'tahun_ajaran_id' => $this->d['ta']->id]);

        Livewire::actingAs(akun(Peran::WaliKelas, $waliLain))->test(Persetujuan::class)->assertDontSee('Demam tinggi')->assertSee('Tidak ada pengajuan yang menunggu');
    });

    it('Waka Kesiswaan melihat dispensasi tetapi bukan sakit/izin', function () {
        ($this->harian)(JenisIzin::Sakit);
        $disp = app(AjukanIzinHarian::class)->jalankan($this->d['userOrtuBudi'], $this->d['siswa']['Budi'], JenisIzin::Dispensasi, SENIN_UJI, SENIN_UJI, 'Lomba sains mewakili sekolah');

        $t = Livewire::actingAs($this->d['userWakaKes'])->test(Persetujuan::class)
            ->assertSee('Lomba sains mewakili sekolah')->assertDontSee('Demam tinggi');
        $t->call('setujui', 'harian-'.$disp->id);

        expect($disp->refresh()->status)->toBe(StatusIzin::Disetujui);
    });

    it('guru melihat jam yang diajarnya dan menyetujui; guru piket menyetujui sekali', function () {
        $izin = ($this->perJam)();

        $jamBudi = $izin->jam()->where('jadwal_pelajaran_id', $this->d['jadwal']->id)->first();
        $jamDewi = $izin->jam()->where('jadwal_pelajaran_id', $this->d['jadwal2']->id)->first();

        Livewire::actingAs($this->d['userBudi'])->test(Persetujuan::class)
            ->assertSee('jam yang Anda ajar (1)')->assertDontSee('Biologi')->assertSee('Matematika')
            ->call('setujui', 'jam-'.$jamBudi->id);
        Livewire::actingAs($this->d['userDewi'])->test(Persetujuan::class)->assertSee('Biologi')->call('setujui', 'jam-'.$jamDewi->id);

        Livewire::actingAs($this->d['userPiket'])->test(Persetujuan::class)
            ->assertSee('Guru piket (1)')->assertSee('Ani')->assertSee('Jam ke-1, 2')
            ->call('setujui', 'piket-'.$izin->id);

        expect($izin->refresh()->status)->toBe(StatusIzin::Disetujui);
    });

    it('guru piket pada tanggal lain atau guru biasa tidak melihat bagian piket', function () {
        ($this->perJam)();

        Livewire::actingAs($this->d['userDewi'])->test(Persetujuan::class)->assertDontSee('Guru piket (');
        Livewire::actingAs($this->d['userBudi'])->test(Persetujuan::class)->assertDontSee('Guru piket (');
    });

    it('tidak dapat memutuskan kartu yang bukan haknya lewat manipulasi kunci', function () {
        $izin = ($this->harian)();

        Livewire::actingAs($this->d['userBudi'])->test(Persetujuan::class)->call('setujui', 'harian-'.$izin->id)->assertForbidden();

        Livewire::actingAs($this->d['userBudi'])->test(Persetujuan::class)->call('setujui', 'bukanjenis-1')->assertNotFound();
        expect($izin->refresh()->status)->toBe(StatusIzin::Diajukan);
    });

    it('akun tanpa tugas persetujuan ditolak', function () {
        foreach ([$this->d['userAni'], $this->d['userOrtuAni'], akun(Peran::KepalaSekolah)] as $user) {
            $this->actingAs($user)->get(route('persetujuan'))->assertForbidden();
        }
    });

    it('menampilkan keputusan terakhir pengguna', function () {
        $izin = ($this->harian)();
        app(PutuskanIzin::class)->harian($this->d['userSiti'], $izin, true);

        Livewire::actingAs($this->d['userSiti'])->test(Persetujuan::class)->assertSee('Keputusan terakhir Anda')->assertSee('disetujui');
    });

    it('antrean menghitung seluruh jenis tugas', function () {
        ($this->harian)();
        ($this->perJam)([$this->d['jadwal']->id]);
        $antrean = app(AntreanPersetujuan::class);

        expect($antrean->jumlah($this->d['userSiti']))->toBe(1)
            ->and($antrean->jumlah($this->d['userBudi']))->toBe(1)
            ->and($antrean->jumlah($this->d['userPiket']))->toBe(1)
            ->and($antrean->jumlah($this->d['userDewi']))->toBe(0)
            ->and($antrean->jumlah($this->d['userAni']))->toBe(0);
    });
});

describe('menu beranda', function () {
    it('menampilkan menu izin dan persetujuan sesuai peran', function () {
        ($this->harian)();

        $this->actingAs($this->d['userOrtuAni'])->get(route('beranda'))->assertSee('Izin anak')->assertDontSee('Persetujuan izin');
        $this->actingAs($this->d['userAni'])->get(route('beranda'))->assertSee('Izin tidak mengikuti pelajaran')->assertDontSee('Persetujuan izin');
        $this->actingAs($this->d['userSiti'])->get(route('beranda'))->assertSee('Persetujuan izin')->assertSee('1 menunggu');
        $this->actingAs($this->d['userBudi'])->get(route('beranda'))->assertSee('Persetujuan izin')->assertDontSee('Izin anak');
        $this->actingAs(akun(Peran::KepalaSekolah))->get(route('beranda'))->assertDontSee('Persetujuan izin')->assertDontSee('Izin anak');
    });
});

describe('panel admin perizinan', function () {
    it('admin TU memantau pengajuan dengan filter dan tidak dapat membuat atau mengubahnya', function () {
        $admin = akun(Peran::AdminTu);
        $sakit = ($this->harian)(JenisIzin::Sakit);
        $perJam = ($this->perJam)();
        app(PutuskanIzin::class)->harian($this->d['userSiti'], $sakit, true);

        $this->actingAs($admin);
        Filament\Facades\Filament::setCurrentPanel('admin');

        $this->get(PengajuanIzinResource::getUrl())->assertOk();

        Livewire::test(ManagePengajuanIzins::class)
            ->assertCanSeeTableRecords([$sakit, $perJam])
            ->filterTable('status', 'disetujui')
            ->assertCanSeeTableRecords([$sakit])->assertCanNotSeeTableRecords([$perJam])
            ->removeTableFilter('status')
            ->filterTable('jenis', 'per_jam')
            ->assertCanSeeTableRecords([$perJam])->assertCanNotSeeTableRecords([$sakit]);

        expect(PengajuanIzinResource::canCreate())->toBeFalse();
    });

    it('guru dan orang tua tidak dapat membuka halaman perizinan admin', function () {
        Filament\Facades\Filament::setCurrentPanel('admin');

        foreach ([$this->d['userBudi'], $this->d['userOrtuAni'], $this->d['userSiti']] as $user) {
            $this->actingAs($user)->get(PengajuanIzinResource::getUrl())->assertForbidden();
        }
    });
});
