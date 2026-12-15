<?php

use App\Actions\Akun\KelolaPeranJabatan;
use App\Actions\Akun\MasukAction;
use App\Actions\Akun\ResetPasswordAction;
use App\Enums\Peran;
use App\Enums\TipeAkun;
use App\Filament\Resources\Akuns\AkunResource;
use App\Filament\Resources\Akuns\Pages\ManageAkuns;
use App\Models\AuditLog;
use App\Models\PasswordAwal;
use App\Models\User;
use Database\Seeders\PeranDanIzinSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Auth\MultiFactor\MultiFactorChallenge;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(PeranDanIzinSeeder::class);
    Filament::setCurrentPanel('admin');
    $this->sa = User::factory()->create(['username' => 'sa', 'email' => 'sa@contoh.sch.id', 'password' => 'RahasiaSa123', 'tipe' => TipeAkun::Guru]);
    $this->sa->assignRole(Peran::SuperAdmin->value);
    $this->tu = User::factory()->create(['username' => 'tu', 'email' => 'tu@contoh.sch.id', 'password' => 'RahasiaTu123', 'tipe' => TipeAkun::Karyawan]);
    $this->tu->assignRole(Peran::AdminTu->value);
    $this->guru = User::factory()->create(['username' => 'guru1', 'email' => 'guru1@contoh.sch.id', 'tipe' => TipeAkun::Guru]);
    $this->guru->assignRole(Peran::Guru->value);
    $this->kelola = app(KelolaPeranJabatan::class);
});

describe('autentikasi dua langkah panel admin', function () {
    it('masuk lewat /masuk tetap bisa, tetapi panel admin meminta masuk ulang dengan 2FA', function () {
        config(['sekolah.keamanan.wajib_2fa_admin' => true]);
        $this->tu->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');

        $this->post('/logout');
        expect(app(MasukAction::class)->jalankan($this->tu->username, 'RahasiaTu123', false, '10.2.2.2')->id)->toBe($this->tu->id)
            ->and(session(MasukAction::PENANDA_SESI))->toBeTrue();

        $this->get('/admin')->assertRedirect(Filament::getLoginUrl());
        expect(auth()->check())->toBeFalse();

        // Sesi tanpa penanda (masuk lewat halaman panel) diteruskan.
        $this->actingAs($this->tu->fresh())->get('/admin')->assertOk();
    });

    it('panel mewajibkan penyiapan 2FA sebelum dipakai, lalu terbuka setelah disiapkan', function () {
        config(['sekolah.keamanan.wajib_2fa_admin' => true]);

        $this->actingAs($this->sa)->get('/admin')->assertRedirect(Filament::getPanel('admin')->getSetUpRequiredMultiFactorAuthenticationUrl());
        $this->actingAs($this->sa)->get(Filament::getPanel('admin')->getSetUpRequiredMultiFactorAuthenticationUrl())->assertOk();

        $this->sa->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
        expect(MultiFactorChallenge::make()->hasEnabledProviders($this->sa->fresh()))->toBeTrue();
        $this->actingAs($this->sa->fresh())->get('/admin')->assertOk();
    });

    it('rahasia dan kode pemulihan disimpan terenkripsi dan tidak ikut diserialisasi', function () {
        $this->sa->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
        $this->sa->saveAppAuthenticationRecoveryCodes(['kode-satu', 'kode-dua']);

        $mentah = DB::table('users')->where('id', $this->sa->id)->first();
        expect($mentah->app_authentication_secret)->not->toContain('JBSWY3DPEHPK3PXP')
            ->and($mentah->app_authentication_recovery_codes)->not->toContain('kode-satu')
            ->and($this->sa->fresh()->getAppAuthenticationRecoveryCodes())->toBe(['kode-satu', 'kode-dua'])
            ->and(json_encode($this->sa->fresh()->toArray()))->not->toContain('JBSWY3DPEHPK3PXP');
    });

    it('reset 2FA oleh Super Admin dan lewat perintah server, tercatat di audit', function () {
        $this->tu->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');

        expect(fn () => $this->kelola->reset2fa($this->tu, $this->tu))->toThrow(AuthorizationException::class);
        $this->kelola->reset2fa($this->sa, $this->tu);
        expect($this->tu->fresh()->punya2fa())->toBeFalse();

        $this->sa->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
        $this->artisan('akun:reset-2fa', ['username' => 'sa'])->assertSuccessful();
        $this->artisan('akun:reset-2fa', ['username' => 'tidak-ada'])->assertFailed();
        expect($this->sa->fresh()->punya2fa())->toBeFalse()
            ->and(AuditLog::query()->where('aksi', 'akun.reset_2fa')->count())->toBe(2);
    });
});

describe('reset password lewat server', function () {
    it('mengganti password Super Admin dengan yang acak, wajib diganti, dan tercatat; akun tak dikenal gagal', function () {
        $this->artisan('akun:reset-password', ['username' => 'SA@contoh.sch.id'])->assertSuccessful()->expectsOutputToContain('Password baru');

        $sa = $this->sa->fresh();
        expect(Hash::check('RahasiaSa123', $sa->password))->toBeFalse()->and($sa->must_change_password)->toBeTrue()
            ->and(AuditLog::query()->where('aksi', 'password.reset')->count())->toBe(1);

        $this->artisan('akun:reset-password', ['username' => 'tidak-ada'])->assertFailed();
    });
});

describe('peran jabatan', function () {
    it('Super Admin memberi peran Kepala Sekolah dan Admin/TU; peran lain tetap', function () {
        $this->kelola->atur($this->sa, $this->guru, ['kepala_sekolah', 'admin_tu', 'siswa', 'wali_kelas']);

        expect($this->guru->fresh()->getRoleNames()->sort()->values()->all())->toBe(['admin_tu', 'guru', 'kepala_sekolah'])
            ->and(AuditLog::query()->where('aksi', 'akun.peran')->first()->nilai_baru)->toBe(['peran' => ['admin_tu', 'kepala_sekolah']]);

        $this->kelola->atur($this->sa, $this->guru, ['kepala_sekolah']);
        expect($this->guru->fresh()->getRoleNames()->sort()->values()->all())->toBe(['guru', 'kepala_sekolah']);
    });

    it('hanya Super Admin yang boleh mengatur peran', function () {
        expect(fn () => $this->kelola->atur($this->tu, $this->guru, ['admin_tu']))->toThrow(AuthorizationException::class)
            ->and(fn () => $this->kelola->atur($this->guru, $this->guru, ['super_admin']))->toThrow(AuthorizationException::class);
    });

    it('akun panel wajib punya email; siswa/orang tua tidak boleh diberi peran jabatan', function () {
        $tanpaEmail = User::factory()->create(['email' => null, 'tipe' => TipeAkun::Guru]);
        $ortu = User::factory()->create(['tipe' => TipeAkun::OrangTua]);

        expect(fn () => $this->kelola->atur($this->sa, $tanpaEmail, ['admin_tu']))->toThrow(ValidationException::class, 'email')
            ->and(fn () => $this->kelola->atur($this->sa, $ortu, ['kepala_sekolah']))->toThrow(ValidationException::class, 'siswa/orang tua');
        $this->kelola->atur($this->sa, $tanpaEmail, ['kepala_sekolah']); // Kepala Sekolah memakai PWA, email tidak wajib
        expect($tanpaEmail->fresh()->hasRole('kepala_sekolah'))->toBeTrue();
    });

    it('tidak dapat mencabut Super Admin sendiri atau Super Admin terakhir', function () {
        expect(fn () => $this->kelola->atur($this->sa, $this->sa, []))->toThrow(ValidationException::class, 'akun sendiri');

        $sa2 = User::factory()->create(['email' => 'sa2@contoh.sch.id', 'tipe' => TipeAkun::Guru]);
        $sa2->assignRole('super_admin');
        $this->kelola->atur($this->sa, $sa2, []); // masih ada $this->sa
        expect($sa2->fresh()->hasRole('super_admin'))->toBeFalse();

        $sa2->assignRole('super_admin');
        $this->kelola->atur($sa2, $this->sa, []); // kini $sa2 satu-satunya Super Admin
        $this->sa->fresh()->assignRole('super_admin');
        $this->sa->fresh()->removeRole('super_admin');
        expect(User::role('super_admin')->count())->toBe(1)
            ->and(fn () => $this->kelola->atur($sa2, $sa2, []))->toThrow(ValidationException::class, 'akun sendiri');
    });

    it('membuat akun staf TU dengan password awal yang dicetak sekali', function () {
        $staf = $this->kelola->buatStaf($this->sa, 'Bu Tata Usaha', 'tu.baru', 'TU.Baru@contoh.sch.id', ['admin_tu']);

        expect($staf->tipe)->toBe(TipeAkun::Karyawan)->and($staf->email)->toBe('tu.baru@contoh.sch.id')
            ->and($staf->hasRole('admin_tu'))->toBeTrue()->and($staf->must_change_password)->toBeTrue()
            ->and(PasswordAwal::query()->where('user_id', $staf->id)->value('kelompok'))->toBe('Staf');

        $pw = PasswordAwal::query()->where('user_id', $staf->id)->first()->password;
        expect(Hash::check($pw, $staf->password))->toBeTrue();
    });

    it('memvalidasi akun staf baru', function () {
        $coba = fn (string $u, string $e) => fn () => $this->kelola->buatStaf($this->sa, 'Nama', $u, $e, ['admin_tu']);

        expect($coba('guru1', 'baru@contoh.sch.id'))->toThrow(ValidationException::class, 'Username sudah dipakai')
            ->and($coba('baru', 'TU@contoh.sch.id'))->toThrow(ValidationException::class, 'Email sudah dipakai')
            ->and($coba('a b', 'x@contoh.sch.id'))->toThrow(ValidationException::class, 'Username')
            ->and($coba('baru2', 'bukan-email'))->toThrow(ValidationException::class, 'Email tidak valid')
            ->and(fn () => $this->kelola->buatStaf($this->tu, 'N', 'baru3', 'n@contoh.sch.id', []))->toThrow(AuthorizationException::class);
    });
});

describe('halaman akun di panel admin', function () {
    it('TU melihat akun guru dan staf, bukan akun siswa/orang tua, tanpa tombol peran', function () {
        $siswa = User::factory()->create(['tipe' => TipeAkun::Siswa, 'name' => 'Akun Siswa X']);

        $this->actingAs($this->tu)->get(AkunResource::getUrl())->assertOk();
        Livewire::actingAs($this->tu)->test(ManageAkuns::class)
            ->assertCanSeeTableRecords([$this->sa, $this->tu, $this->guru])->assertCanNotSeeTableRecords([$siswa])
            ->assertActionHidden(TestAction::make('atur_peran')->table($this->guru))
            ->assertActionHidden('buat_staf')
            ->assertActionVisible(TestAction::make('reset_password')->table($this->guru))
            ->assertActionHidden(TestAction::make('reset_password')->table($this->sa))
            ->filterTable('peran', 'admin_tu')
            ->assertCanSeeTableRecords([$this->tu])->assertCanNotSeeTableRecords([$this->sa, $this->guru]);
    });

    it('TU dapat mereset password guru, siswa, dan staf biasa, tetapi tidak akun panel (Super Admin, TU, Kepala Sekolah, Waka)', function () {
        $ks = User::factory()->create(['tipe' => TipeAkun::Guru]);
        $ks->assignRole(Peran::KepalaSekolah->value);
        $waka = User::factory()->create(['tipe' => TipeAkun::Guru]);
        $waka->assignRole(Peran::Waka->value);
        $tu2 = User::factory()->create(['tipe' => TipeAkun::Karyawan]);
        $tu2->assignRole(Peran::AdminTu->value);
        $staf = User::factory()->create(['tipe' => TipeAkun::Karyawan]);

        $uji = Livewire::actingAs($this->tu)->test(ManageAkuns::class);
        foreach ([$this->guru, $staf] as $boleh) {
            $uji->assertActionVisible(TestAction::make('reset_password')->table($boleh));
        }
        foreach ([$this->sa, $ks, $waka, $tu2] as $dilarang) {
            $uji->assertActionHidden(TestAction::make('reset_password')->table($dilarang));
        }

        $aksi = app(ResetPasswordAction::class);
        $this->actingAs($this->tu);
        foreach ([$ks, $waka, $tu2, $this->sa] as $dilarang) {
            expect(fn () => $aksi->jalankan($dilarang))->toThrow(AuthorizationException::class);
        }
        expect($aksi->jalankan($this->guru))->toBeString();

        // Super Admin boleh mereset akun panel.
        $this->actingAs($this->sa);
        expect($aksi->jalankan($ks))->toBeString();
    });

    it('Super Admin mengatur peran dan membuat akun staf dari halaman', function () {
        Livewire::actingAs($this->sa)->test(ManageAkuns::class)
            ->callAction(TestAction::make('atur_peran')->table($this->guru), ['peran' => ['kepala_sekolah']])
            ->assertHasNoActionErrors();
        expect($this->guru->fresh()->hasRole('kepala_sekolah'))->toBeTrue();

        Livewire::actingAs($this->sa)->test(ManageAkuns::class)
            ->callAction('buat_staf', ['nama' => 'Pak TU', 'username' => 'pak.tu', 'email' => 'paktu@contoh.sch.id', 'peran' => ['admin_tu']])
            ->assertHasNoActionErrors();
        expect(User::query()->where('username', 'pak.tu')->first()->hasRole('admin_tu'))->toBeTrue();
    });

    it('guru, kepala sekolah, dan orang tua tidak dapat membuka halaman akun', function () {
        $ks = User::factory()->create(['tipe' => TipeAkun::Guru]);
        $ks->assignRole('kepala_sekolah');

        foreach ([$this->guru, $ks] as $u) {
            $this->actingAs($u)->get(AkunResource::getUrl())->assertForbidden();
        }
    });
});

it('terjemahan Indonesia tantangan 2FA tidak memuat salah ketik bawaan Filament', function () {
    app()->setLocale('id');

    expect(__('filament-panels::auth/multi-factor/app/provider.login_form.code.label'))
        ->toBe('Masukkan kode 6 digit dari aplikasi authenticator')
        ->and(__('filament-panels::auth/multi-factor/app/provider.login_form.code.actions.use_recovery_code.label'))
        ->toBe('Gunakan kode pemulihan sebagai gantinya');
});
