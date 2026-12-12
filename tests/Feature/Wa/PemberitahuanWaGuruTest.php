<?php

use App\Actions\IzinMengajar\AjukanIzinMengajar;
use App\Actions\IzinMengajar\PutuskanIzinMengajar;
use App\Enums\KejadianWa;
use App\Enums\Peran;
use App\Filament\Pages\PengaturanFonnte;
use App\Filament\Widgets\PerluPerhatian;
use App\Models\BidangWaka;
use App\Models\Guru;
use App\Models\IzinMengajar;
use App\Models\JurnalMengajar;
use App\Models\NotifikasiWa;
use App\Models\PenugasanWaka;
use App\Models\SesiPembelajaran;
use App\Models\TemplatWa;
use App\Services\Fonnte\PemberitahuanWaGuru;
use App\Services\IzinMengajar\PenyetujuIzinMengajar;
use App\Services\PengaturanSekolah;
use Database\Seeders\PeranDanIzinSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;

require_once __DIR__.'/DasarWa.php';

beforeEach(function () {
    $this->seed(PeranDanIzinSeeder::class);
    $this->d = siapkanIzin();
    waktuUji(SENIN_UJI, '15:30:00'); // semua sesi hari itu sudah lewat
    aktifkanWa();

    $guruKs = Guru::query()->create(['nama' => 'Dra. Kepala Sekolah', 'nik' => '9801', 'no_wa' => '081200000001']);
    $this->ks = akun(Peran::KepalaSekolah, $guruKs);
    $guruWaka = Guru::query()->create(['nama' => 'Waka Kurikulum', 'nik' => '9802', 'no_wa' => '081200000002']);
    $this->wakaKur = akun(Peran::Waka, $guruWaka);
    PenugasanWaka::query()->create(['guru_id' => $guruWaka->id, 'bidang_id' => BidangWaka::query()->where('nama', 'Kurikulum')->value('id'), 'tahun_ajaran_id' => $this->d['ta']->id]);
    nomorGuru($this->d['budi'], '081234560001');

    $this->ajukan = fn (array $ubah = []) => app(AjukanIzinMengajar::class)->jalankan($this->d['userBudi'], array_merge(
        ['jenis' => 'sakit', 'tanggal_mulai' => '2026-12-09', 'tanggal_selesai' => '2026-12-09', 'alasan' => 'Demam dan perlu istirahat'], $ubah));
});

afterEach(fn () => Carbon::setTestNow());

describe('izin mengajar', function () {
    it('pengajuan baru dikabarkan ke Kepala Sekolah saja bila tidak ada delegasi', function () {
        ($this->ajukan)();

        $pesan = NotifikasiWa::query()->get();
        expect($pesan)->toHaveCount(1)
            ->and($pesan[0]->kejadian)->toBe(KejadianWa::IzinGuruBaru)
            ->and($pesan[0]->target)->toBe('6281200000001')
            ->and($pesan[0]->pesan)->toContain('Budi')->toContain('Sakit')->toContain('Demam dan perlu istirahat');
    });

    it('Waka Kurikulum ikut diberi tahu hanya saat delegasi menyala', function () {
        app(PenyetujuIzinMengajar::class)->atur($this->ks, true);
        ($this->ajukan)();

        expect(NotifikasiWa::query()->pluck('target')->sort()->values()->all())->toBe(['6281200000001', '6281200000002']);
    });

    it('penyetuju tanpa nomor dilewati dan pengajuan tetap berhasil', function () {
        $this->ks->guru->update(['no_wa' => null]);

        $izin = ($this->ajukan)();

        expect($izin->exists)->toBeTrue()->and(NotifikasiWa::count())->toBe(0);
    });

    it('keputusan dikabarkan ke guru pemohon, penolakan memuat alasannya', function () {
        $izin = ($this->ajukan)();
        NotifikasiWa::query()->delete();

        app(PutuskanIzinMengajar::class)->jalankan($this->ks, $izin, true, 'Semoga lekas sehat');
        $setuju = NotifikasiWa::query()->latest('id')->first();
        expect($setuju->kejadian)->toBe(KejadianWa::IzinGuruDisetujui)->and($setuju->target)->toBe('6281234560001')
            ->and($setuju->pesan)->toContain('DISETUJUI')->toContain('Semoga lekas sehat');

        $lain = ($this->ajukan)(['tanggal_mulai' => '2026-12-10', 'tanggal_selesai' => '2026-12-10']);
        app(PutuskanIzinMengajar::class)->jalankan($this->ks, $lain, false, 'Ada ujian praktik');
        $tolak = NotifikasiWa::query()->latest('id')->first();
        expect($tolak->kejadian)->toBe(KejadianWa::IzinGuruDitolak)->and($tolak->pesan)->toContain('DITOLAK')->toContain('Ada ujian praktik');
    });

    it('keputusan yang ditolak kebijakan tidak mengantre pesan', function () {
        $izin = ($this->ajukan)();
        NotifikasiWa::query()->delete();

        expect(fn () => app(PutuskanIzinMengajar::class)->jalankan($this->d['userSiti'], $izin, true))->toThrow(AuthorizationException::class)
            ->and(NotifikasiWa::count())->toBe(0);
    });

    it('templat yang dinonaktifkan tidak mengirim apa pun', function () {
        TemplatWa::query()->create(['kejadian' => KejadianWa::IzinGuruBaru, 'isi' => KejadianWa::IzinGuruBaru->templatBawaan(), 'aktif' => false]);

        ($this->ajukan)();

        expect(NotifikasiWa::count())->toBe(0);
    });
});

describe('pengingat sesi belum terisi', function () {
    it('mengingatkan guru dengan daftar sesi dan batas pengisian', function () {
        expect(app(PemberitahuanWaGuru::class)->ingatkanSesiBelumTerisi())->toBe(1);

        $pesan = NotifikasiWa::query()->where('kejadian', KejadianWa::PengingatSesi->value)->get();
        expect($pesan)->toHaveCount(1)
            ->and($pesan[0]->target)->toBe('6281234560001')
            ->and($pesan[0]->pesan)->toContain('Budi')->toContain('07-12-2026')->toContain('jam ke-1')->toContain('X E-1')->toContain('Matematika')
            ->toContain('08-12-2026'); // batas H+1
    });

    it('hanya satu pengingat per guru per hari walau dijalankan berulang', function () {
        app(PemberitahuanWaGuru::class)->ingatkanSesiBelumTerisi();
        expect(app(PemberitahuanWaGuru::class)->ingatkanSesiBelumTerisi())->toBe(0)
            ->and(NotifikasiWa::count())->toBe(1);
    });

    it('sesi yang sudah terisi lengkap tidak diingatkan', function () {
        SesiPembelajaranTerisi($this->d, $this->d['sesi']);
        SesiPembelajaranTerisi($this->d, $this->d['sesi2'] ?? SesiPembelajaran::query()->where('jadwal_pelajaran_id', $this->d['jadwal2']->id)->first());

        expect(app(PemberitahuanWaGuru::class)->ingatkanSesiBelumTerisi())->toBe(0);
    });

    it('guru berizin disetujui tidak diingatkan, guru tanpa nomor dilewati', function () {
        IzinMengajar::query()->create(['guru_id' => $this->d['budi']->id, 'tanggal_mulai' => '2026-12-07', 'tanggal_selesai' => '2026-12-07', 'jenis' => 'sakit', 'alasan' => 'Sakit', 'status' => 'disetujui']);
        expect(app(PemberitahuanWaGuru::class)->ingatkanSesiBelumTerisi())->toBe(0);

        IzinMengajar::query()->delete();
        $this->d['budi']->update(['no_wa' => null]);
        expect(app(PemberitahuanWaGuru::class)->ingatkanSesiBelumTerisi())->toBe(0)->and(NotifikasiWa::count())->toBe(0);
    });

    it('sesi yang melewati batas pengisian tidak diingatkan lagi', function () {
        waktuUji('2026-12-09', '15:30:00'); // H+2: guru tak lagi boleh mengisi

        expect(app(PemberitahuanWaGuru::class)->ingatkanSesiBelumTerisi())->toBe(0);
    });

    it('perintah artisan mengantre pengingat dan terdaftar di penjadwal', function () {
        $this->artisan('presensi:ingatkan')->expectsOutputToContain('1 guru')->assertSuccessful();
        $this->artisan('schedule:list')->expectsOutputToContain('presensi:ingatkan --otomatis')->assertSuccessful();
    });
});

describe('ringkasan jam kosong', function () {
    it('dikirim ke Kepala Sekolah dan Waka Kurikulum, sekali sehari', function () {
        expect(app(PemberitahuanWaGuru::class)->ringkasanJamKosong())->toBe(2);

        $pesan = NotifikasiWa::query()->where('kejadian', KejadianWa::RingkasanJamKosong->value)->get();
        expect($pesan->pluck('target')->sort()->values()->all())->toBe(['6281200000001', '6281200000002'])
            ->and($pesan[0]->pesan)->toContain('07-12-2026')->toContain('Budi')->toContain('jam ke-');

        expect(app(PemberitahuanWaGuru::class)->ringkasanJamKosong())->toBe(0);
    });

    it('tidak mengirim bila tidak ada jam kosong', function () {
        SesiPembelajaranTerisi($this->d, $this->d['sesi']);
        SesiPembelajaranTerisi($this->d, SesiPembelajaran::query()->where('jadwal_pelajaran_id', $this->d['jadwal2']->id)->first());

        expect(app(PemberitahuanWaGuru::class)->ringkasanJamKosong())->toBe(0)->and(NotifikasiWa::count())->toBe(0);
    });

    it('Waka non-Kurikulum tidak menerima', function () {
        $this->wakaKur->guru->update(['no_wa' => null]);
        nomorGuru($this->d['wakaKes'] ?? $this->d['userWakaKes']->guru, '081200000009');

        app(PemberitahuanWaGuru::class)->ringkasanJamKosong();

        expect(NotifikasiWa::query()->pluck('target')->all())->toBe(['6281200000001']);
    });

    it('perintah artisan --ringkasan mengantre ringkasan', function () {
        $this->artisan('presensi:ingatkan --ringkasan')->expectsOutputToContain('2 penerima')->assertSuccessful();
    });
});

describe('jadwal otomatis dan pengaturan jam', function () {
    beforeEach(function () {
        Cache::flush();
        $this->jenis = fn (KejadianWa $k) => NotifikasiWa::query()->where('kejadian', $k->value)->count();
    });

    it('tidak mengirim sebelum jamnya, lalu sekali per hari sesudahnya', function () {
        waktuUji(SENIN_UJI, '15:00:00');
        $this->artisan('presensi:ingatkan --otomatis')->assertSuccessful();
        expect(NotifikasiWa::count())->toBe(0);

        waktuUji(SENIN_UJI, '15:35:00');
        $this->artisan('presensi:ingatkan --otomatis')->expectsOutputToContain('Pengingat diantrekan')->assertSuccessful();
        expect(($this->jenis)(KejadianWa::PengingatSesi))->toBe(1)->and(($this->jenis)(KejadianWa::RingkasanJamKosong))->toBe(0);

        waktuUji(SENIN_UJI, '16:35:00');
        $this->artisan('presensi:ingatkan --otomatis')->assertSuccessful();
        expect(($this->jenis)(KejadianWa::RingkasanJamKosong))->toBe(2);

        // Pemeriksaan berikutnya pada hari yang sama tidak mengantre apa pun lagi.
        waktuUji(SENIN_UJI, '17:00:00');
        $this->artisan('presensi:ingatkan --otomatis')->assertSuccessful();
        expect(NotifikasiWa::count())->toBe(3);
    });

    it('jam mengikuti pengaturan', function () {
        app(PengaturanSekolah::class)->simpan('wa.jam_pengingat', '14:00');
        app(PengaturanSekolah::class)->simpan('wa.jam_ringkasan', '18:00');

        waktuUji(SENIN_UJI, '14:10:00');
        $this->artisan('presensi:ingatkan --otomatis')->assertSuccessful();
        expect(($this->jenis)(KejadianWa::PengingatSesi))->toBe(1)->and(($this->jenis)(KejadianWa::RingkasanJamKosong))->toBe(0);

        waktuUji(SENIN_UJI, '18:01:00');
        $this->artisan('presensi:ingatkan --otomatis')->assertSuccessful();
        expect(($this->jenis)(KejadianWa::RingkasanJamKosong))->toBe(2);
    });

    it('jam yang rusak di pengaturan kembali ke bawaan', function () {
        app(PengaturanSekolah::class)->simpan('wa.jam_pengingat', 'sore');

        expect(app(App\Services\Fonnte\PengaturanFonnte::class)->jamPengingat())->toBe('15:30');
    });

    it('Super Admin mengatur jam dari halaman pengaturan WhatsApp', function () {
        $this->actingAs(akun(Peran::SuperAdmin));

        Livewire::test(PengaturanFonnte::class)
            ->fillForm(['jam_pengingat' => '14:30', 'jam_ringkasan' => '15:45'])
            ->call('simpan')->assertHasNoFormErrors();
        expect(app(App\Services\Fonnte\PengaturanFonnte::class)->jamPengingat())->toBe('14:30')
            ->and(app(App\Services\Fonnte\PengaturanFonnte::class)->jamRingkasan())->toBe('15:45');

        Livewire::test(PengaturanFonnte::class)
            ->fillForm(['jam_pengingat' => '16:00', 'jam_ringkasan' => '15:00'])
            ->call('simpan')->assertHasFormErrors(['jam_ringkasan']);
    });
});

describe('kesiapan penerima', function () {
    it('tanpa masalah bila Kepala Sekolah dan Waka Kurikulum tertaut dan bernomor', function () {
        expect(app(PemberitahuanWaGuru::class)->kendalaPenerimaPimpinan())->toBe([]);
    });

    it('melaporkan akun tak tertaut, nomor kosong, dan Waka Kurikulum yang belum ditetapkan', function () {
        $this->ks->guru->update(['no_wa' => null]);
        $this->wakaKur->guru->update(['no_wa' => null]);
        $kepsekLepas = akun(Peran::KepalaSekolah);

        $kendala = app(PemberitahuanWaGuru::class)->kendalaPenerimaPimpinan();
        expect($kendala)->toHaveCount(3)
            ->and(implode(' ', $kendala))->toContain('belum tertaut ke data guru')->toContain('Kepala Sekolah Dra. Kepala Sekolah belum punya nomor')->toContain('Waka Kurikulum Waka Kurikulum belum punya nomor');

        PenugasanWaka::query()->delete();
        expect(implode(' ', app(PemberitahuanWaGuru::class)->kendalaPenerimaPimpinan()))->toContain('Belum ada Waka Kurikulum');
        expect($kepsekLepas->exists)->toBeTrue();
    });

    it('menghitung guru yang mengajar tetapi belum bernomor', function () {
        $sebelum = app(PemberitahuanWaGuru::class)->jumlahGuruMengajarTanpaNomor(); // Budi bernomor

        $this->d['budi']->update(['no_wa' => null]);
        expect(app(PemberitahuanWaGuru::class)->jumlahGuruMengajarTanpaNomor())->toBe($sebelum + 1);

        // Guru tanpa jadwal tidak dihitung.
        Guru::query()->create(['nama' => 'Guru Tanpa Jadwal', 'nik' => '9900']);
        expect(app(PemberitahuanWaGuru::class)->jumlahGuruMengajarTanpaNomor())->toBe($sebelum + 1);
    });

    it('muncul di dasbor admin (Perlu perhatian) dan di halaman pengaturan WhatsApp', function () {
        $this->ks->guru->update(['no_wa' => null]);
        $admin = akun(Peran::SuperAdmin);

        Livewire::actingAs($admin)->test(PerluPerhatian::class)->assertSee('belum dapat menerima WhatsApp');
        Livewire::actingAs($admin)->test(PengaturanFonnte::class)->assertSee('belum punya nomor WhatsApp');
    });
});

function SesiPembelajaranTerisi(array $d, SesiPembelajaran $sesi): void
{
    $sesi->forceFill(['status' => 'terisi', 'diisi_pada' => now()])->save();
    JurnalMengajar::query()->updateOrCreate(['sesi_id' => $sesi->id], ['materi' => 'Materi', 'kemajuan_kelas' => 'Selesai bab 1']);
}
