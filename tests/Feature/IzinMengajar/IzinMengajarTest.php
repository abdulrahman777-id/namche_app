<?php

use App\Actions\IzinMengajar\AjukanIzinMengajar;
use App\Actions\IzinMengajar\BatalkanIzinMengajar;
use App\Actions\IzinMengajar\PutuskanIzinMengajar;
use App\Enums\Peran;
use App\Enums\StatusIzin;
use App\Filament\Pemantauan\Pages\IzinMengajarHalaman;
use App\Filament\Pemantauan\Widgets\IzinGuruMendatang;
use App\Livewire\IzinMengajar\IzinMengajarSaya;
use App\Models\AuditLog;
use App\Models\BidangWaka;
use App\Models\Guru;
use App\Models\IzinMengajar;
use App\Models\JurnalMengajar;
use App\Models\PenugasanWaka;
use App\Models\SesiPembelajaran;
use App\Services\IzinMengajar\PenyetujuIzinMengajar;
use App\Services\Supervisi\RekapGuruMengajar;
use App\Services\Supervisi\SupervisiSesi;
use Database\Seeders\PeranDanIzinSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

require_once __DIR__.'/../Izin/DasarIzin.php';

function dataIzin(array $ubah = []): array
{
    return array_merge(['jenis' => 'sakit', 'tanggal_mulai' => '2026-12-09', 'tanggal_selesai' => '2026-12-09', 'alasan' => 'Demam dan perlu istirahat'], $ubah);
}

beforeEach(function () {
    $this->seed(PeranDanIzinSeeder::class);
    $this->d = siapkanIzin(); // Senin 7 Des 2026 pukul 08:00; sesi 7 Des jam 1 (Budi) sudah lewat dan belum disimpan
    $this->ks = akun(Peran::KepalaSekolah);
    $wk = Guru::query()->create(['nama' => 'Waka Kurikulum', 'nik' => '802']);
    $this->wakaKur = akun(Peran::Waka, $wk);
    PenugasanWaka::query()->create(['guru_id' => $wk->id, 'bidang_id' => BidangWaka::query()->where('nama', 'Kurikulum')->value('id'), 'tahun_ajaran_id' => $this->d['ta']->id]);
});

afterEach(fn () => Carbon::setTestNow());

describe('pengajuan', function () {
    it('guru mengajukan izin satu hari dan statusnya diajukan', function () {
        $izin = app(AjukanIzinMengajar::class)->jalankan($this->d['userBudi'], dataIzin());

        expect($izin->guru_id)->toBe($this->d['budi']->id)->and($izin->status)->toBe(StatusIzin::Diajukan)
            ->and($izin->rentangTampil())->toContain('seharian')
            ->and(AuditLog::query()->where('aksi', 'izin_mengajar.ajukan')->count())->toBe(1);
    });

    it('izin berjam hanya untuk satu hari dan jamnya harus runtut', function () {
        $izin = app(AjukanIzinMengajar::class)->jalankan($this->d['userBudi'], dataIzin(['jam_dari' => 1, 'jam_sampai' => 2]));
        expect($izin->jam_dari)->toBe(1)->and($izin->jam_sampai)->toBe(2)->and($izin->rentangTampil())->toContain('jam ke-1 s.d. 2');

        expect(fn () => app(AjukanIzinMengajar::class)->jalankan($this->d['userBudi'], dataIzin(['tanggal_mulai' => '2026-12-10', 'tanggal_selesai' => '2026-12-11', 'jam_dari' => 1, 'jam_sampai' => 2])))
            ->toThrow(ValidationException::class, 'satu hari');
        expect(fn () => app(AjukanIzinMengajar::class)->jalankan($this->d['userBudi'], dataIzin(['tanggal_mulai' => '2026-12-12', 'tanggal_selesai' => '2026-12-12', 'jam_dari' => 4, 'jam_sampai' => 2])))
            ->toThrow(ValidationException::class);
    });

    it('batas waktu: boleh sebelum hari H, sesudahnya paling lama tiga hari, rentang paling panjang empat belas hari', function () {
        // Hari ini Senin 7 Des: 4 Des (3 hari lalu) masih boleh, 3 Des tidak.
        expect(app(AjukanIzinMengajar::class)->jalankan($this->d['userBudi'], dataIzin(['tanggal_mulai' => '2026-12-04', 'tanggal_selesai' => '2026-12-04']))->exists)->toBeTrue();
        expect(fn () => app(AjukanIzinMengajar::class)->jalankan($this->d['userBudi'], dataIzin(['tanggal_mulai' => '2026-12-03', 'tanggal_selesai' => '2026-12-03'])))
            ->toThrow(ValidationException::class, 'hari setelahnya');
        expect(app(AjukanIzinMengajar::class)->jalankan($this->d['userBudi'], dataIzin(['tanggal_mulai' => '2027-01-04', 'tanggal_selesai' => '2027-01-08']))->exists)->toBeTrue();
        expect(fn () => app(AjukanIzinMengajar::class)->jalankan($this->d['userBudi'], dataIzin(['tanggal_mulai' => '2026-12-20', 'tanggal_selesai' => '2027-01-03'])))
            ->toThrow(ValidationException::class, '14 hari');
        expect(fn () => app(AjukanIzinMengajar::class)->jalankan($this->d['userBudi'], dataIzin(['tanggal_mulai' => '2026-12-18', 'tanggal_selesai' => '2026-12-17'])))
            ->toThrow(ValidationException::class);
    });

    it('menolak jenis, alasan, atau tanggal yang tidak valid', function () {
        foreach ([['jenis' => 'liburan'], ['alasan' => 'x'], ['tanggal_mulai' => 'besok'], ['alasan' => str_repeat('a', 501)]] as $salah) {
            expect(fn () => app(AjukanIzinMengajar::class)->jalankan($this->d['userBudi'], dataIzin($salah)))->toThrow(ValidationException::class);
        }
        expect(IzinMengajar::query()->count())->toBe(0);
    });

    it('menolak pengajuan yang bertumpuk, tetapi jam yang tidak beririsan pada hari yang sama diizinkan', function () {
        app(AjukanIzinMengajar::class)->jalankan($this->d['userBudi'], dataIzin(['jam_dari' => 1, 'jam_sampai' => 2]));

        expect(fn () => app(AjukanIzinMengajar::class)->jalankan($this->d['userBudi'], dataIzin(['jam_dari' => 2, 'jam_sampai' => 3])))->toThrow(ValidationException::class, 'Sudah ada pengajuan')
            ->and(fn () => app(AjukanIzinMengajar::class)->jalankan($this->d['userBudi'], dataIzin()))->toThrow(ValidationException::class, 'Sudah ada pengajuan')
            ->and(app(AjukanIzinMengajar::class)->jalankan($this->d['userBudi'], dataIzin(['jam_dari' => 3, 'jam_sampai' => 4]))->exists)->toBeTrue();
    });

    it('hanya guru yang boleh mengajukan', function () {
        foreach ([$this->d['userAni'], $this->d['userOrtuAni'], $this->ks, akun(Peran::AdminTu), akun(Peran::Guru)] as $bukanGuru) { // Guru terakhir tanpa data guru
            expect(fn () => app(AjukanIzinMengajar::class)->jalankan($bukanGuru, dataIzin()))->toThrow(AuthorizationException::class);
        }
    });
});

describe('keputusan', function () {
    beforeEach(function () {
        $this->izin = app(AjukanIzinMengajar::class)->jalankan($this->d['userBudi'], dataIzin());
    });

    it('Kepala Sekolah menyetujui dan keputusan tercatat di audit', function () {
        $izin = app(PutuskanIzinMengajar::class)->jalankan($this->ks, $this->izin, true, 'Semoga lekas sehat');

        expect($izin->status)->toBe(StatusIzin::Disetujui)->and($izin->diputuskan_oleh)->toBe($this->ks->id)
            ->and($izin->catatan_keputusan)->toBe('Semoga lekas sehat')
            ->and(AuditLog::query()->where('aksi', 'izin_mengajar.setuju')->count())->toBe(1);
    });

    it('penolakan wajib beralasan', function () {
        expect(fn () => app(PutuskanIzinMengajar::class)->jalankan($this->ks, $this->izin, false, '  '))->toThrow(ValidationException::class);

        $izin = app(PutuskanIzinMengajar::class)->jalankan($this->ks, $this->izin, false, 'Ada ujian pada hari itu');
        expect($izin->status)->toBe(StatusIzin::Ditolak);
    });

    it('yang sudah diputuskan tidak dapat diputuskan lagi', function () {
        app(PutuskanIzinMengajar::class)->jalankan($this->ks, $this->izin, true);

        expect(fn () => app(PutuskanIzinMengajar::class)->jalankan($this->ks, $this->izin, false, 'Berubah pikiran'))->toThrow(AuthorizationException::class);
    });

    it('guru, TU, Super Admin, dan Waka non-Kurikulum tidak dapat memutuskan; Waka Kurikulum hanya bila didelegasikan', function () {
        foreach ([$this->d['userBudi'], $this->d['userSiti'], akun(Peran::AdminTu), akun(Peran::SuperAdmin), $this->d['userWakaKes'], $this->wakaKur] as $u) {
            expect(fn () => app(PutuskanIzinMengajar::class)->jalankan($u, $this->izin, true))->toThrow(AuthorizationException::class);
        }

        app(PenyetujuIzinMengajar::class)->atur($this->ks, true);
        expect(fn () => app(PutuskanIzinMengajar::class)->jalankan($this->d['userWakaKes'], $this->izin, true))->toThrow(AuthorizationException::class);
        expect(app(PutuskanIzinMengajar::class)->jalankan($this->wakaKur, $this->izin, true)->status)->toBe(StatusIzin::Disetujui)
            ->and(AuditLog::query()->where('aksi', 'izin_mengajar.delegasi')->count())->toBe(1);
    });

    it('delegasi hanya dapat diatur Kepala Sekolah', function () {
        expect(fn () => app(PenyetujuIzinMengajar::class)->atur($this->wakaKur, true))->toThrow(HttpException::class);
        expect(app(PenyetujuIzinMengajar::class)->delegasiAktif())->toBeFalse();
    });

    it('penyetuju tidak dapat memutuskan izinnya sendiri', function () {
        app(PenyetujuIzinMengajar::class)->atur($this->ks, true);
        $izinWaka = app(AjukanIzinMengajar::class)->jalankan($this->wakaKur, dataIzin(['jenis' => 'dinas', 'alasan' => 'Rapat dinas di dinas pendidikan']));

        expect(fn () => app(PutuskanIzinMengajar::class)->jalankan($this->wakaKur, $izinWaka, true))->toThrow(AuthorizationException::class);
        expect(app(PutuskanIzinMengajar::class)->jalankan($this->ks, $izinWaka, true)->status)->toBe(StatusIzin::Disetujui);
    });

    it('guru membatalkan pengajuannya; yang sudah disetujui hanya sebelum hari pertama', function () {
        expect(app(BatalkanIzinMengajar::class)->jalankan($this->d['userBudi'], $this->izin)->status)->toBe(StatusIzin::Dibatalkan);

        $depan = app(AjukanIzinMengajar::class)->jalankan($this->d['userBudi'], dataIzin(['tanggal_mulai' => '2026-12-15', 'tanggal_selesai' => '2026-12-15']));
        app(PutuskanIzinMengajar::class)->jalankan($this->ks, $depan, true);
        expect(app(BatalkanIzinMengajar::class)->jalankan($this->d['userBudi'], $depan->refresh())->status)->toBe(StatusIzin::Dibatalkan);

        $hariIni = app(AjukanIzinMengajar::class)->jalankan($this->d['userBudi'], dataIzin(['tanggal_mulai' => '2026-12-07', 'tanggal_selesai' => '2026-12-07']));
        app(PutuskanIzinMengajar::class)->jalankan($this->ks, $hariIni, true);
        expect(fn () => app(BatalkanIzinMengajar::class)->jalankan($this->d['userBudi'], $hariIni->refresh()))->toThrow(AuthorizationException::class)
            ->and(fn () => app(BatalkanIzinMengajar::class)->jalankan($this->d['userSiti'], $this->izin))->toThrow(AuthorizationException::class);
    });
});

describe('dampak pada supervisi dan rekap', function () {
    function izinDisetujui(array $d, array $ubah = []): IzinMengajar
    {
        return IzinMengajar::query()->create(array_merge([
            'guru_id' => $d['budi']->id, 'tanggal_mulai' => '2026-12-07', 'tanggal_selesai' => '2026-12-07', 'jenis' => 'sakit',
            'alasan' => 'Sakit', 'status' => 'disetujui',
        ], $ubah));
    }

    it('sesi yang lewat tanpa terisi tetapi berizin disetujui bukan jam kosong', function () {
        $supervisi = app(SupervisiSesi::class);
        expect($supervisi->kategoriSesi($this->d['sesi']))->toBe('belum_diisi');

        izinDisetujui($this->d);

        expect($supervisi->kategoriSesi($this->d['sesi']->refresh()))->toBe('izin')
            ->and($supervisi->hitung(Carbon::parse('2026-12-07'), Carbon::parse('2026-12-07'), null, null))->toMatchArray(['izin' => 1, 'belum_diisi' => 0]);
    });

    it('izin yang diajukan, ditolak, atau dibatalkan tidak menutup jam kosong', function () {
        foreach (['diajukan', 'ditolak', 'dibatalkan'] as $status) {
            $izin = izinDisetujui($this->d, ['status' => $status]);
            expect(app(SupervisiSesi::class)->kategoriSesi($this->d['sesi']->refresh()))->toBe('belum_diisi', $status);
            $izin->delete();
        }
    });

    it('izin berjam hanya menutup jam yang tercakup, dan guru lain tidak terpengaruh', function () {
        // Sesi 7 Des jam 1 (07:00–07:45) milik Budi; jam 2 milik Dewi (berakhir 08:30, belum berlangsung).
        izinDisetujui($this->d, ['jam_dari' => 2, 'jam_sampai' => 3]);
        expect(app(SupervisiSesi::class)->kategoriSesi($this->d['sesi']->refresh()))->toBe('belum_diisi');

        IzinMengajar::query()->delete();
        izinDisetujui($this->d, ['guru_id' => $this->d['dewi']->id]);
        expect(app(SupervisiSesi::class)->kategoriSesi($this->d['sesi']->refresh()))->toBe('belum_diisi');

        IzinMengajar::query()->delete();
        izinDisetujui($this->d, ['jam_dari' => 1, 'jam_sampai' => 1]);
        expect(app(SupervisiSesi::class)->kategoriSesi($this->d['sesi']->refresh()))->toBe('izin');
    });

    it('guru yang tetap mengisi sesi berizin dihitung mengajar', function () {
        izinDisetujui($this->d);
        $this->d['sesi']->update(['status' => 'terisi', 'diisi_pada' => '2026-12-07 07:30:00']);
        JurnalMengajar::query()->create(['sesi_id' => $this->d['sesi']->id, 'materi' => 'Materi', 'kemajuan_kelas' => 'Bab 1']);

        expect(app(SupervisiSesi::class)->kategoriSesi($this->d['sesi']->refresh()))->toBe('tepat_waktu');
    });

    it('rekap menghitung izin terpisah dan tidak menjadikannya pembagi persen', function () {
        foreach (['2026-12-01', '2026-12-02', '2026-12-03', '2026-12-04'] as $i => $tgl) {
            $s = SesiPembelajaran::query()->create(['jadwal_pelajaran_id' => $this->d['jadwal']->id, 'tanggal' => $tgl, 'kelas_id' => $this->d['k1']->id, 'guru_id_aktual' => $this->d['budi']->id, 'status' => $i < 2 ? 'selesai' : 'belum', 'diisi_pada' => $i < 2 ? $tgl.' 10:00:00' : null]);
            if ($i < 2) {
                JurnalMengajar::query()->create(['sesi_id' => $s->id, 'materi' => 'M', 'kemajuan_kelas' => 'K']);
            }
        }
        izinDisetujui($this->d, ['tanggal_mulai' => '2026-12-03', 'tanggal_selesai' => '2026-12-04']);

        $rekap = app(RekapGuruMengajar::class);
        $budi = $rekap->bulan(Carbon::parse('2026-12-10'))->firstWhere('guru_id', $this->d['budi']->id);

        // 1-2 Des mengajar; 3-4 Des berizin; 7 Des jam kosong (belum disimpan dan tidak berizin).
        expect($budi)->toMatchArray(['terjadwal' => 5, 'tepat_waktu' => 2, 'izin' => 2, 'jam_kosong' => 1, 'persen' => 67])
            ->and($rekap->total($rekap->bulan(Carbon::parse('2026-12-10'))))->toMatchArray(['izin' => 2, 'jam_kosong' => 1, 'persen' => 67]);
    });
});

describe('halaman guru', function () {
    it('guru mengajukan dan membatalkan lewat halaman izin mengajar', function () {
        Livewire::actingAs($this->d['userBudi'])->test(IzinMengajarSaya::class)
            ->set('alasan', 'Demam tinggi sejak kemarin')->set('tanggal_mulai', '2026-12-09')->set('tanggal_selesai', '2026-12-09')
            ->call('ajukan')->assertHasNoErrors()->assertSee('Pengajuan terkirim')->assertSee('Demam tinggi sejak kemarin');

        $izin = IzinMengajar::query()->firstOrFail();
        Livewire::actingAs($this->d['userBudi'])->test(IzinMengajarSaya::class)->call('batalkan', $izin->id)->assertSee('Pengajuan dibatalkan');
        expect($izin->refresh()->status)->toBe(StatusIzin::Dibatalkan);
    });

    it('galat validasi tampil di formulir, dan hanya pemilik yang dapat membatalkan', function () {
        Livewire::actingAs($this->d['userBudi'])->test(IzinMengajarSaya::class)
            ->set('alasan', 'x')->call('ajukan')->assertHasErrors(['alasan']);

        $izin = app(AjukanIzinMengajar::class)->jalankan($this->d['userBudi'], dataIzin());
        Livewire::actingAs($this->d['userSiti'])->test(IzinMengajarSaya::class)->call('batalkan', $izin->id)->assertForbidden();
    });

    it('halaman terbuka bagi guru dan ditolak bagi siswa, orang tua, dan Kepala Sekolah', function () {
        $this->actingAs($this->d['userBudi'])->get(route('izin.mengajar'))->assertOk()->assertSee('Izin mengajar');
        foreach ([$this->d['userAni'], $this->d['userOrtuAni'], $this->ks] as $u) {
            $this->actingAs($u)->get(route('izin.mengajar'))->assertForbidden();
        }
    });
});

describe('panel pemantauan', function () {
    beforeEach(function () {
        Filament\Facades\Filament::setCurrentPanel('pemantauan');
        $this->izin = app(AjukanIzinMengajar::class)->jalankan($this->d['userBudi'], dataIzin());
    });

    it('Kepala Sekolah menyetujui dan menolak dari tabel izin mengajar', function () {
        $this->actingAs($this->ks);

        Livewire::test(IzinMengajarHalaman::class)
            ->assertCanSeeTableRecords([$this->izin])->assertSee('Demam')
            ->callTableAction('setujui', $this->izin);
        expect($this->izin->refresh()->status)->toBe(StatusIzin::Disetujui);

        $lain = app(AjukanIzinMengajar::class)->jalankan($this->d['userSiti'], dataIzin(['tanggal_mulai' => '2026-12-10', 'tanggal_selesai' => '2026-12-10']));
        Livewire::test(IzinMengajarHalaman::class)
            ->callTableAction('tolak', $lain, ['catatan' => 'Ada rapat penting'])->assertHasNoTableActionErrors();
        expect($lain->refresh()->status)->toBe(StatusIzin::Ditolak)->and($lain->catatan_keputusan)->toBe('Ada rapat penting');
    });

    it('Waka Kurikulum hanya melihat; aksi muncul setelah didelegasikan', function () {
        $this->actingAs($this->wakaKur);
        expect(IzinMengajarHalaman::canAccess())->toBeTrue();
        Livewire::test(IzinMengajarHalaman::class)
            ->assertTableActionHidden('setujui', $this->izin)->assertActionHidden('delegasi');

        app(PenyetujuIzinMengajar::class)->atur($this->ks, true);
        Livewire::test(IzinMengajarHalaman::class)->assertTableActionVisible('setujui', $this->izin);
    });

    it('Kepala Sekolah mengaktifkan delegasi dari halaman', function () {
        $this->actingAs($this->ks);

        Livewire::test(IzinMengajarHalaman::class)->assertActionVisible('delegasi')->callAction('delegasi');
        expect(app(PenyetujuIzinMengajar::class)->delegasiAktif())->toBeTrue();
    });

    it('Waka non-Kurikulum dan guru tidak dapat membuka halaman, widget tampil bagi pimpinan', function () {
        $this->actingAs($this->d['userWakaKes']);
        expect(IzinMengajarHalaman::canAccess())->toBeFalse();
        $this->get('/pemantauan/izin-mengajar')->assertForbidden();

        $this->actingAs($this->ks);
        Livewire::test(IzinGuruMendatang::class)->assertSee('1 pengajuan menunggu keputusan Anda');

        app(PutuskanIzinMengajar::class)->jalankan($this->ks, $this->izin, true);
        Livewire::test(IzinGuruMendatang::class)->assertSee('Budi')->assertSee('Tidak ada pengajuan yang menunggu');
    });
});

describe('lampiran', function () {
    it('guru melampirkan berkas saat mengajukan lewat halaman izin mengajar', function () {
        Storage::fake('local');

        Livewire::actingAs($this->d['userBudi'])->test(IzinMengajarSaya::class)
            ->set('alasan', 'Demam tinggi sejak kemarin')->set('tanggal_mulai', '2026-12-09')->set('tanggal_selesai', '2026-12-09')
            ->set('lampiran', UploadedFile::fake()->create('surat-dokter.pdf', 200, 'application/pdf'))
            ->call('ajukan')->assertHasNoErrors()->assertSee('Lihat lampiran');

        $izin = IzinMengajar::query()->firstOrFail();
        expect($izin->lampiran)->toStartWith('izin-mengajar/');
        Storage::disk('local')->assertExists($izin->lampiran);
    });

    it('berkas dibuang bila pengajuan ditolak aturan bisnis', function () {
        Storage::fake('local');

        Livewire::actingAs($this->d['userBudi'])->test(IzinMengajarSaya::class)
            ->set('alasan', 'x')->set('lampiran', UploadedFile::fake()->image('bukti.png'))
            ->call('ajukan')->assertHasErrors(['alasan']);

        expect(Storage::disk('local')->allFiles('izin-mengajar'))->toBe([]);
    });

    it('aturan lampiran: JPG/PNG/PDF dari isi berkas, maksimal 3 MB, dan opsional', function () {
        $periksa = fn ($berkas) => Validator::make(['lampiran' => $berkas], ['lampiran' => IzinMengajarSaya::ATURAN_LAMPIRAN])->passes();

        expect($periksa(UploadedFile::fake()->image('a.jpg')))->toBeTrue()
            ->and($periksa(UploadedFile::fake()->create('a.pdf', 100, 'application/pdf')))->toBeTrue()
            ->and($periksa(UploadedFile::fake()->create('a.pdf', 4000, 'application/pdf')))->toBeFalse()
            ->and($periksa(UploadedFile::fake()->create('a.exe', 10, 'application/x-msdownload')))->toBeFalse()
            ->and($periksa(null))->toBeTrue();
    });

    it('hanya pemohon dan penyetuju yang dapat membuka lampiran', function () {
        Storage::fake('local');
        Storage::disk('local')->put('izin-mengajar/surat.pdf', '%PDF-1.4 uji');
        $izin = app(AjukanIzinMengajar::class)->jalankan($this->d['userBudi'], dataIzin(), 'izin-mengajar/surat.pdf');

        foreach ([$this->d['userBudi'], $this->ks] as $boleh) {
            $this->actingAs($boleh)->get(route('izin.mengajar.lampiran', $izin))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        }
        // Waka Kurikulum tanpa delegasi, guru lain, siswa, dan orang tua tidak berhak.
        foreach ([$this->wakaKur, $this->d['userSiti'], $this->d['userAni'], $this->d['userOrtuAni']] as $tidak) {
            $this->actingAs($tidak)->get(route('izin.mengajar.lampiran', $izin))->assertForbidden();
        }

        app(PenyetujuIzinMengajar::class)->atur($this->ks, true);
        $this->actingAs($this->wakaKur)->get(route('izin.mengajar.lampiran', $izin))->assertOk();
    });

    it('mengembalikan 404 bila tidak ada lampiran atau berkas hilang', function () {
        Storage::fake('local');
        $tanpa = app(AjukanIzinMengajar::class)->jalankan($this->d['userBudi'], dataIzin());
        $this->actingAs($this->d['userBudi'])->get(route('izin.mengajar.lampiran', $tanpa))->assertNotFound();

        $hilang = app(AjukanIzinMengajar::class)->jalankan($this->d['userBudi'], dataIzin(['tanggal_mulai' => '2026-12-10', 'tanggal_selesai' => '2026-12-10']), 'izin-mengajar/tidak-ada.pdf');
        $this->actingAs($this->d['userBudi'])->get(route('izin.mengajar.lampiran', $hilang))->assertNotFound();
    });
});
