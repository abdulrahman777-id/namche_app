<?php

use App\Enums\KejadianWa;
use App\Enums\Peran;
use App\Enums\StatusNotifikasi;
use App\Filament\Pages\PengaturanFonnte;
use App\Filament\Resources\NotifikasiWas\NotifikasiWaResource;
use App\Filament\Resources\NotifikasiWas\Pages\ManageNotifikasiWas;
use App\Filament\Resources\Siswas\Pages\EditSiswa;
use App\Filament\Resources\Siswas\RelationManagers\OrangTuaRelationManager;
use App\Filament\Resources\TemplatWas\Pages\ManageTemplatWas;
use App\Filament\Resources\TemplatWas\TemplatWaResource;
use App\Models\AuditLog;
use App\Models\NotifikasiWa;
use App\Models\OrangTua;
use App\Models\TemplatWa;
use App\Services\Fonnte\AntreanWa;
use App\Services\Fonnte\PengaturanFonnte as Pengaturan;
use App\Services\Fonnte\TemplatPesan;
use Database\Seeders\PeranDanIzinSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

require_once __DIR__.'/DasarWa.php';

beforeEach(function () {
    $this->seed(PeranDanIzinSeeder::class);
    waktuUji();
    Filament::setCurrentPanel('admin');
    $this->sa = akun(Peran::SuperAdmin);
});

afterEach(fn () => Carbon::setTestNow());

describe('halaman pengaturan Fonnte', function () {
    it('hanya Super Admin yang dapat membukanya', function () {
        $this->actingAs($this->sa)->get(PengaturanFonnte::getUrl())->assertOk();

        foreach ([Peran::AdminTu, Peran::KepalaSekolah, Peran::Guru, Peran::OrangTua] as $peran) {
            $this->actingAs(akun($peran))->get(PengaturanFonnte::getUrl())->assertForbidden();
            $this->actingAs(akun($peran))->get(NotifikasiWaResource::getUrl())->assertForbidden();
            $this->actingAs(akun($peran))->get(TemplatWaResource::getUrl())->assertForbidden();
        }
    });

    it('berjalan tanpa token dan menampilkan peringatan', function () {
        $this->actingAs($this->sa);

        Livewire::test(PengaturanFonnte::class)->assertOk()->assertSee('Token Fonnte belum diisi');
    });

    it('menyimpan token terenkripsi, tidak pernah menampilkannya kembali, dan mengaudit tanpa token', function () {
        $this->actingAs($this->sa);

        $halaman = Livewire::test(PengaturanFonnte::class)
            ->fillForm(['token' => TOKEN_UJI])
            ->call('simpan')->assertHasNoFormErrors();

        $mentah = DB::table('pengaturan')->where('kunci', 'wa.token')->value('nilai');
        expect($mentah)->not->toContain(TOKEN_UJI)
            ->and(app(Pengaturan::class)->token())->toBe(TOKEN_UJI)
            ->and(app(Pengaturan::class)->tokenTersamar())->toEndWith('1234')->not->toContain('tokenRAHASIA');

        $halaman->assertSet('data.token', null)->assertDontSee(TOKEN_UJI)->assertSee('1234');
        expect(AuditLog::query()->where('aksi', 'wa.pengaturan')->get()->map(fn ($a) => json_encode($a->nilai_baru).json_encode($a->nilai_lama))->join(''))
            ->not->toContain('RAHASIA')->toContain('diganti');

        // Render ulang dari nol juga tidak membocorkan token.
        Livewire::test(PengaturanFonnte::class)->assertDontSee(TOKEN_UJI)->assertDontSee('tokenRAHASIA');
    });

    it('mengosongkan isian token tidak menimpa token yang ada, dan token dapat dihapus', function () {
        aktifkanWa();
        $this->actingAs($this->sa);

        Livewire::test(PengaturanFonnte::class)->fillForm(['token' => ''])->call('simpan');
        expect(app(Pengaturan::class)->token())->toBe(TOKEN_UJI);

        Livewire::test(PengaturanFonnte::class)->fillForm(['hapus_token' => true])->call('simpan');
        expect(app(Pengaturan::class)->adaToken())->toBeFalse();
    });

    it('menyimpan pengaturan kirim dan mencatat perubahannya di audit log', function () {
        $this->actingAs($this->sa);

        Livewire::test(PengaturanFonnte::class)
            ->fillForm(['aktif' => false, 'kode_negara' => '62', 'jeda_min' => 3, 'jeda_maks' => 9, 'jam_mulai' => '07:00', 'jam_selesai' => '19:30', 'maks_percobaan' => 5, 'wajib_verifikasi' => false])
            ->call('simpan')->assertHasNoFormErrors();

        $p = app(Pengaturan::class);
        expect($p->aktif())->toBeFalse()->and($p->wajibVerifikasi())->toBeFalse()
            ->and($p->jeda())->toBe([3, 9])->and($p->jamKirim())->toBe(['07:00', '19:30'])->and($p->maksPercobaan())->toBe(5);

        $audit = AuditLog::query()->where('aksi', 'wa.pengaturan')->latest('id')->first();
        expect($audit->nilai_baru)->toMatchArray(['aktif' => '0', 'jeda_min' => '3', 'jam_mulai' => '07:00'])
            ->and($audit->user_id)->toBe($this->sa->id);
    });

    it('menolak jeda maksimal di bawah minimal dan jam selesai sebelum jam mulai', function () {
        $this->actingAs($this->sa);

        Livewire::test(PengaturanFonnte::class)
            ->fillForm(['jeda_min' => 10, 'jeda_maks' => 5, 'jam_mulai' => '10:00', 'jam_selesai' => '09:00'])
            ->call('simpan')->assertHasFormErrors(['jeda_maks', 'jam_selesai']);
    });

    it('cek status perangkat menampilkan terhubung atau terputus', function () {
        aktifkanWa(['api.fonnte.com/device' => Http::response(['status' => true, 'device' => '6280000000000', 'device_status' => 'connect', 'quota' => '50'])]);
        $this->actingAs($this->sa);

        Livewire::test(PengaturanFonnte::class)->callAction('cekStatus')->assertNotified('Perangkat terhubung.');

        aktifkanWa(['api.fonnte.com/device' => Http::response(['status' => true, 'device_status' => 'disconnect'])]);
        Livewire::test(PengaturanFonnte::class)->callAction('cekStatus')->assertNotified('Perangkat TERPUTUS. Hubungkan ulang nomor di dasbor Fonnte.');
    });

    it('cek status tanpa token memberi tahu tanpa memanggil jaringan', function () {
        Http::fake();
        $this->actingAs($this->sa);

        Livewire::test(PengaturanFonnte::class)->callAction('cekStatus')->assertNotified('Token Fonnte belum diisi.');
        Http::assertNothingSent();
    });

    it('kirim pesan uji ke nomor yang dimasukkan, tanpa mencatat nomor penuh di audit', function () {
        aktifkanWa();
        $this->actingAs($this->sa);

        Livewire::test(PengaturanFonnte::class)->callAction('pesanUji', ['nomor' => '0812-3456-7899'])->assertNotified('Pesan uji diterima Fonnte');

        expect(permintaanKirim())->toHaveCount(1)->and(permintaanKirim()[0]['target'])->toBe('6281234567899')
            ->and(json_encode(AuditLog::query()->where('aksi', 'wa.pesan_uji')->first()->nilai_baru))->not->toContain('6281234567899');
    });

    it('pesan uji menolak nomor tidak valid dan melaporkan kegagalan Fonnte', function () {
        aktifkanWa(['api.fonnte.com/send' => Http::response(['status' => false, 'reason' => 'insufficient quota'])]);
        $this->actingAs($this->sa);

        Livewire::test(PengaturanFonnte::class)->callAction('pesanUji', ['nomor' => 'abc'])->assertHasActionErrors(['nomor']);
        Livewire::test(PengaturanFonnte::class)->callAction('pesanUji', ['nomor' => '081234567899'])->assertNotified('Pesan uji gagal');
    });
});

describe('templat pesan', function () {
    it('membuat baris templat bawaan untuk setiap kejadian', function () {
        $this->actingAs($this->sa);

        Livewire::test(ManageTemplatWas::class)->assertOk();

        expect(TemplatWa::count())->toBe(count(KejadianWa::cases()));
    });

    it('mengubah templat dan menampilkan pratinjau dengan data contoh', function () {
        $this->actingAs($this->sa);
        $halaman = Livewire::test(ManageTemplatWas::class);
        $alpa = TemplatWa::query()->where('kejadian', 'alpa')->first();

        $halaman->callAction(TestAction::make('edit')->table($alpa), ['isi' => 'Halo {nama_siswa} dari {kelas} alpa jam {jam}', 'aktif' => true])
            ->assertHasNoActionErrors();

        expect($alpa->fresh()->isi)->toBe('Halo {nama_siswa} dari {kelas} alpa jam {jam}')
            ->and(app(TemplatPesan::class)->render($alpa->kejadian, KejadianWa::dataContoh(), $alpa->fresh()->isi))
            ->toBe('Halo Ani Contoh dari X E-1 alpa jam 2')
            ->and(AuditLog::query()->where('aksi', 'wa.templat')->exists())->toBeTrue();
    });

    it('menolak placeholder tak dikenal dan templat verifikasi tanpa {kode}', function (string $kejadian, string $isi) {
        $this->actingAs($this->sa);
        $halaman = Livewire::test(ManageTemplatWas::class); // membuat baris templat bawaan

        $halaman->callAction(TestAction::make('edit')->table(TemplatWa::query()->where('kejadian', $kejadian)->first()), ['isi' => $isi, 'aktif' => true])
            ->assertHasActionErrors(['isi']);
    })->with([
        'placeholder asing' => ['alpa', 'Halo {rahasia}'],
        'verifikasi tanpa kode' => ['verifikasi', 'Kode Anda ada di aplikasi'],
    ]);

    it('templat yang dinonaktifkan menghentikan pesan kejadian itu', function () {
        $this->actingAs($this->sa);
        Livewire::test(ManageTemplatWas::class);
        TemplatWa::query()->where('kejadian', 'alpa')->update(['aktif' => false]);

        expect(app(AntreanWa::class)->antre(KejadianWa::Alpa, '081234567890', []))->toBeNull();
    });
});

describe('log pengiriman', function () {
    beforeEach(function () {
        $this->actingAs($this->sa);
        $buat = fn (string $status, string $no) => NotifikasiWa::query()->create([
            'kejadian' => 'alpa', 'target' => $no, 'pesan' => 'Pesan rahasia siswa', 'status' => $status,
            'dijadwalkan_pada' => now(), 'respons' => 'x', 'percobaan' => 1,
        ]);
        $this->terkirim = $buat('terkirim', '6281234567801');
        $this->gagal = $buat('gagal', '6281234567802');
    });

    it('memfilter berdasarkan status dan menyamarkan nomor tujuan', function () {
        Livewire::test(ManageNotifikasiWas::class)
            ->assertCanSeeTableRecords([$this->terkirim, $this->gagal])
            ->filterTable('status', 'gagal')->assertCanSeeTableRecords([$this->gagal])->assertCanNotSeeTableRecords([$this->terkirim])
            ->assertDontSee('6281234567802')->assertSee('6281••••••802');
    });

    it('kirim ulang mengembalikan pesan gagal ke antrean', function () {
        Livewire::test(ManageNotifikasiWas::class)
            ->callAction(TestAction::make('kirimUlang')->table($this->gagal))
            ->assertNotified('Pesan diantrekan ulang');

        expect($this->gagal->fresh()->status)->toBe(StatusNotifikasi::Menunggu)->and($this->gagal->fresh()->percobaan)->toBe(0);
    });

    it('kirim ulang tidak tersedia untuk pesan yang sudah terkirim', function () {
        Livewire::test(ManageNotifikasiWas::class)->assertActionHidden(TestAction::make('kirimUlang')->table($this->terkirim));
    });

    it('kirim ulang semua yang gagal', function () {
        $lagi = NotifikasiWa::query()->create(['kejadian' => 'alpa', 'target' => '6281234567803', 'pesan' => 'x', 'status' => 'gagal', 'dijadwalkan_pada' => now()]);

        Livewire::test(ManageNotifikasiWas::class)->callAction('kirimUlangSemua')->assertNotified('2 pesan diantrekan ulang');

        expect(NotifikasiWa::query()->where('status', 'gagal')->count())->toBe(0)->and($lagi->fresh()->status)->toBe(StatusNotifikasi::Menunggu);
    });
});

describe('data orang tua di panel admin', function () {
    it('admin mengisi nomor, dinormalisasi, dan dapat menandainya terverifikasi', function () {
        $d = siapkanIzin();
        $ibu = OrangTua::query()->where('siswa_id', $d['siswa']['Ani']->id)->first();
        $this->actingAs(akun(Peran::AdminTu));

        $halaman = Livewire::test(OrangTuaRelationManager::class, ['ownerRecord' => $d['siswa']['Ani'], 'pageClass' => EditSiswa::class]);

        $halaman->callAction(TestAction::make('edit')->table($ibu), ['hubungan' => 'ibu', 'nama' => 'Ibu Ani', 'no_wa' => '0812-3456-7801', 'no_wa_terverifikasi_pada' => true])
            ->assertHasNoActionErrors();
        expect($ibu->fresh()->no_wa)->toBe('6281234567801')->and($ibu->fresh()->no_wa_terverifikasi_pada)->not->toBeNull();

        $halaman->callAction(TestAction::make('edit')->table($ibu), ['hubungan' => 'ibu', 'nama' => 'Ibu Ani', 'no_wa' => '0812-3456-7999', 'no_wa_terverifikasi_pada' => false])
            ->assertHasNoActionErrors();
        expect($ibu->fresh()->no_wa)->toBe('6281234567999')->and($ibu->fresh()->no_wa_terverifikasi_pada)->toBeNull();

        $halaman->callAction(TestAction::make('edit')->table($ibu), ['hubungan' => 'ibu', 'nama' => 'Ibu Ani', 'no_wa' => 'bukan nomor'])
            ->assertHasActionErrors(['no_wa']);
    });
});
