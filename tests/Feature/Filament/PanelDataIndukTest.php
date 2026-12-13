<?php

use App\Actions\Impor\BuatPratinjauImpor;
use App\Enums\JenisImpor;
use App\Enums\Peran;
use App\Filament\Resources\Gurus\GuruResource;
use App\Filament\Resources\Gurus\Pages\CreateGuru;
use App\Filament\Resources\Gurus\Pages\ListGurus;
use App\Filament\Resources\Impors\ImporResource;
use App\Filament\Resources\Impors\Pages\ManageImpors;
use App\Filament\Resources\Karyawans\KaryawanResource;
use App\Filament\Resources\Karyawans\Pages\ManageKaryawans;
use App\Filament\Resources\Kelas\KelasResource;
use App\Filament\Resources\PenugasanBks\PenugasanBkResource;
use App\Filament\Resources\PenugasanWakas\PenugasanWakaResource;
use App\Filament\Resources\Ruangs\Pages\ManageRuangs;
use App\Filament\Resources\Ruangs\RuangResource;
use App\Filament\Resources\Sekolahs\Pages\ManageSekolahs;
use App\Filament\Resources\Sekolahs\SekolahResource;
use App\Filament\Resources\Semesters\SemesterResource;
use App\Filament\Resources\Siswas\Pages\ListSiswas;
use App\Filament\Resources\Siswas\SiswaResource;
use App\Filament\Resources\TahunAjarans\Pages\ManageTahunAjarans;
use App\Filament\Resources\TahunAjarans\TahunAjaranResource;
use App\Filament\Resources\WaliKelas\Pages\ManageWaliKelas;
use App\Filament\Resources\WaliKelas\WaliKelasResource;
use App\Models\Guru;
use App\Models\Impor;
use App\Models\Karyawan;
use App\Models\Kelas;
use App\Models\PasswordAwal;
use App\Models\Rombel;
use App\Models\Ruang;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Models\WaliKelas;
use Database\Seeders\PeranDanIzinSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\BerkasDapodik;

beforeEach(function () {
    Storage::fake('local');
    $this->seed(PeranDanIzinSeeder::class);

    $this->admin = User::factory()->create();
    $this->admin->assignRole(Peran::AdminTu->value);
    $this->actingAs($this->admin);
    Filament::setCurrentPanel('admin');

    $this->ta = TahunAjaran::query()->create([
        'nama' => '2026/2027', 'tanggal_mulai' => '2026-07-13', 'tanggal_selesai' => '2027-06-26', 'aktif' => true,
    ]);
});

it('semua halaman data induk dapat dibuka admin TU', function () {
    foreach ([
        GuruResource::class, SiswaResource::class, KelasResource::class, KaryawanResource::class,
        TahunAjaranResource::class, SemesterResource::class, SekolahResource::class, WaliKelasResource::class,
        PenugasanBkResource::class, PenugasanWakaResource::class, ImporResource::class, RuangResource::class,
    ] as $resource) {
        $this->get($resource::getUrl())->assertOk();
    }
});

it('panel dan data induk tertutup bagi guru dan kepala sekolah', function () {
    foreach ([Peran::Guru, Peran::KepalaSekolah, Peran::OrangTua] as $peran) {
        $user = User::factory()->create();
        $user->assignRole($peran->value);

        $this->actingAs($user)->get(GuruResource::getUrl())->assertForbidden();
    }
});

it('menambah guru lewat form dan membuat akun otomatis dengan password awal', function () {
    Livewire::test(CreateGuru::class)
        ->fillForm(['nama' => 'Guru Baru', 'nik' => '3471000000000099', 'nip' => '199001012015011001', 'email' => 'baru@contoh.sch.id', 'jk' => 'L'])
        ->call('create')
        ->assertHasNoFormErrors();

    $guru = Guru::query()->where('nik', '3471000000000099')->first();
    $user = User::query()->find($guru->user_id);

    expect($user->username)->toBe('199001012015011001')
        ->and($user->hasRole('guru'))->toBeTrue()
        ->and($user->must_change_password)->toBeTrue()
        ->and(PasswordAwal::query()->where('user_id', $user->id)->exists())->toBeTrue();
});

it('menolak NIK guru yang sudah ada', function () {
    Guru::query()->create(['nama' => 'Lama', 'nik' => '3471000000000099']);

    Livewire::test(CreateGuru::class)
        ->fillForm(['nama' => 'Dobel', 'nik' => '3471000000000099'])
        ->call('create')
        ->assertHasFormErrors(['nik' => 'unique']);
});

it('guru tanpa NIP dan email tersimpan tanpa akun', function () {
    Livewire::test(CreateGuru::class)
        ->fillForm(['nama' => 'Tanpa Akun', 'nik' => '3471000000000088'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Guru::query()->where('nik', '3471000000000088')->value('user_id'))->toBeNull();
});

it('daftar guru dapat dicari dan disaring berdasarkan status dan tugas tambahan', function () {
    $pns = Guru::query()->create(['nama' => 'Budi PNS', 'nik' => '1', 'status_kepegawaian' => 'PNS', 'tugas_tambahan' => 'Wali Kelas']);
    $honor = Guru::query()->create(['nama' => 'Siti Honor', 'nik' => '2', 'status_kepegawaian' => 'Guru Honor Sekolah']);

    Livewire::test(ListGurus::class)
        ->assertCanSeeTableRecords([$pns, $honor])
        ->searchTable('Siti')
        ->assertCanSeeTableRecords([$honor])
        ->assertCanNotSeeTableRecords([$pns])
        ->searchTable('')
        ->filterTable('status_kepegawaian', 'PNS')
        ->assertCanSeeTableRecords([$pns])
        ->assertCanNotSeeTableRecords([$honor])
        ->removeTableFilter('status_kepegawaian')
        ->filterTable('tugas_tambahan', 'Wali Kelas')
        ->assertCanSeeTableRecords([$pns])
        ->assertCanNotSeeTableRecords([$honor]);
});

it('memindahkan siswa antar kelas lewat aksi tabel dan menyimpan riwayat', function () {
    $k1 = Kelas::query()->create(['tahun_ajaran_id' => $this->ta->id, 'tingkat' => 10, 'nama' => 'X E-1']);
    $k2 = Kelas::query()->create(['tahun_ajaran_id' => $this->ta->id, 'tingkat' => 10, 'nama' => 'X E-2']);
    $siswa = Siswa::query()->create(['nama' => 'Ani', 'nisn' => '0012345678']);
    Rombel::query()->create(['kelas_id' => $k1->id, 'siswa_id' => $siswa->id, 'tanggal_mulai' => '2026-07-13']);

    Livewire::test(ListSiswas::class)
        ->callTableAction('pindah_kelas', $siswa, ['kelas_id' => $k2->id, 'alasan' => 'Peminatan']);

    expect($siswa->refresh()->rombelAktif->kelas->nama)->toBe('X E-2')
        ->and(Rombel::query()->where('siswa_id', $siswa->id)->count())->toBe(2);
});

it('daftar siswa dapat disaring per kelas', function () {
    $k1 = Kelas::query()->create(['tahun_ajaran_id' => $this->ta->id, 'tingkat' => 10, 'nama' => 'X E-1']);
    $k2 = Kelas::query()->create(['tahun_ajaran_id' => $this->ta->id, 'tingkat' => 10, 'nama' => 'X E-2']);
    $ani = Siswa::query()->create(['nama' => 'Ani', 'nisn' => '0012345678']);
    $budi = Siswa::query()->create(['nama' => 'Budi', 'nisn' => '0012345679']);
    Rombel::query()->create(['kelas_id' => $k1->id, 'siswa_id' => $ani->id, 'tanggal_mulai' => '2026-07-13']);
    Rombel::query()->create(['kelas_id' => $k2->id, 'siswa_id' => $budi->id, 'tanggal_mulai' => '2026-07-13']);

    Livewire::test(ListSiswas::class)
        ->filterTable('kelas', $k1->id)
        ->assertCanSeeTableRecords([$ani])
        ->assertCanNotSeeTableRecords([$budi]);
});

it('mengaktifkan tahun ajaran lewat aksi tabel', function () {
    $baru = TahunAjaran::query()->create(['nama' => '2027/2028', 'tanggal_mulai' => '2027-07-12', 'tanggal_selesai' => '2028-06-24']);

    Livewire::test(ManageTahunAjarans::class)->callTableAction('aktifkan', $baru);

    expect($baru->refresh()->aktif)->toBeTrue()
        ->and($this->ta->refresh()->aktif)->toBeFalse();
});

it('identitas sekolah hanya dapat dibuat satu kali', function () {
    Livewire::test(ManageSekolahs::class)->assertActionVisible('create');

    Sekolah::query()->create(['nama' => 'SMAN 6 Yogyakarta']);

    Livewire::test(ManageSekolahs::class)->assertActionHidden('create');
});

it('penugasan wali kelas memberi dan mencabut role wali kelas pada akun guru', function () {
    $user = User::factory()->create();
    $guru = Guru::query()->create(['nama' => 'Bu Wali', 'nik' => '5', 'user_id' => $user->id]);
    $kelas = Kelas::query()->create(['tahun_ajaran_id' => $this->ta->id, 'tingkat' => 10, 'nama' => 'X E-1']);

    Livewire::test(ManageWaliKelas::class)
        ->callAction('create', ['tahun_ajaran_id' => $this->ta->id, 'guru_id' => $guru->id, 'kelas_id' => $kelas->id])
        ->assertHasNoFormErrors();

    $penugasan = WaliKelas::query()->firstOrFail();
    expect($user->refresh()->hasRole('wali_kelas'))->toBeTrue();

    $penugasan->delete();
    expect($user->refresh()->hasRole('wali_kelas'))->toBeFalse();
});

it('role wali kelas tetap ada selama guru masih memegang penugasan lain', function () {
    $user = User::factory()->create();
    $guru = Guru::query()->create(['nama' => 'Bu Wali', 'nik' => '6', 'user_id' => $user->id]);
    $k1 = Kelas::query()->create(['tahun_ajaran_id' => $this->ta->id, 'tingkat' => 10, 'nama' => 'X E-1']);
    $k2 = Kelas::query()->create(['tahun_ajaran_id' => $this->ta->id, 'tingkat' => 10, 'nama' => 'X E-2']);
    $a = WaliKelas::query()->create(['guru_id' => $guru->id, 'kelas_id' => $k1->id, 'tahun_ajaran_id' => $this->ta->id]);
    WaliKelas::query()->create(['guru_id' => $guru->id, 'kelas_id' => $k2->id, 'tahun_ajaran_id' => $this->ta->id]);

    $a->delete();

    expect($user->refresh()->hasRole('wali_kelas'))->toBeTrue();
});

it('satu kelas hanya punya satu wali kelas per tahun ajaran', function () {
    $g1 = Guru::query()->create(['nama' => 'A', 'nik' => '7']);
    $g2 = Guru::query()->create(['nama' => 'B', 'nik' => '8']);
    $kelas = Kelas::query()->create(['tahun_ajaran_id' => $this->ta->id, 'tingkat' => 10, 'nama' => 'X E-1']);
    WaliKelas::query()->create(['guru_id' => $g1->id, 'kelas_id' => $kelas->id, 'tahun_ajaran_id' => $this->ta->id]);

    expect(fn () => WaliKelas::query()->create(['guru_id' => $g2->id, 'kelas_id' => $kelas->id, 'tahun_ajaran_id' => $this->ta->id]))
        ->toThrow(QueryException::class);
});

it('mengunggah berkas lewat halaman impor menghasilkan pratinjau', function () {
    $path = BerkasDapodik::buat(sys_get_temp_dir().'/guru-'.uniqid().'.xlsx', JenisImpor::Guru, [[
        'Nama' => 'Budi', 'NIK' => '3471000000000001', 'NIP' => '198001012005011001', 'Email' => 'budi@contoh.sch.id',
    ]]);
    $berkas = UploadedFile::fake()->createWithContent('guru.xlsx', (string) file_get_contents($path));

    Livewire::test(ManageImpors::class)
        ->callAction('impor_baru', ['jenis' => 'guru', 'berkas' => $berkas])
        ->assertHasNoFormErrors();

    $impor = Impor::query()->firstOrFail();
    expect($impor->status)->toBe('pratinjau')
        ->and($impor->ringkasan['baru'])->toBe(1)
        ->and($impor->nama_file)->toBe('guru.xlsx')
        ->and(Guru::query()->count())->toBe(0);
});

it('menerapkan impor lewat aksi tabel', function () {
    $path = 'impor/g-'.uniqid().'.xlsx';
    BerkasDapodik::buat(Storage::disk('local')->path($path), JenisImpor::Guru, [[
        'Nama' => 'Budi', 'NIK' => '3471000000000001', 'NIP' => '198001012005011001',
    ]]);
    $impor = app(BuatPratinjauImpor::class)->jalankan($path, 'g.xlsx', JenisImpor::Guru, $this->admin);

    Livewire::test(ManageImpors::class)->callTableAction('terapkan', $impor);

    expect($impor->refresh()->status)->toBe('selesai')
        ->and(Guru::query()->count())->toBe(1);
});

it('laporan masalah impor dapat diunduh sebagai CSV oleh admin saja', function () {
    $impor = Impor::query()->create([
        'jenis' => 'guru', 'nama_file' => 'g.xlsx', 'status' => 'pratinjau',
        'masalah' => [['baris' => 7, 'nama' => 'Tanpa NIK', 'tingkat' => 'error', 'pesan' => 'NIK kosong.']],
    ]);

    $this->get(route('impor.masalah', $impor))
        ->assertOk()
        ->assertDownload()
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

    $guru = User::factory()->create();
    $guru->assignRole(Peran::Guru->value);
    $this->actingAs($guru)->get(route('impor.masalah', $impor))->assertForbidden();
});

it('impor tidak dapat dibuat langsung dari formulir', function () {
    expect(ImporResource::canCreate())->toBeFalse();
});

it('mengelola ruang: tambah, nama dan kode harus unik, jenis wajib', function () {
    Livewire::test(ManageRuangs::class)
        ->callAction('create', ['nama' => 'Lab Fisika', 'kode' => 'LF-1', 'jenis' => 'laboratorium', 'kapasitas' => 32, 'kondisi' => 'baik', 'luas' => 70.5, 'aktif' => true])
        ->assertHasNoFormErrors();

    $r = Ruang::query()->where('nama', 'Lab Fisika')->first();
    expect($r->kapasitas)->toBe(32)->and($r->jenis->label())->toBe('Laboratorium')->and($r->aktif)->toBeTrue();

    Livewire::test(ManageRuangs::class)
        ->callAction('create', ['nama' => 'Lab Fisika', 'kode' => 'LF-1', 'jenis' => 'laboratorium'])
        ->assertHasFormErrors(['nama' => 'unique', 'kode' => 'unique']);

    Livewire::test(ManageRuangs::class)
        ->callAction('create', ['nama' => 'Tanpa Jenis'])
        ->assertHasFormErrors(['jenis' => 'required']);
});

it('ruang dapat diedit, dinonaktifkan, dan dihapus', function () {
    $r = Ruang::query()->create(['nama' => 'Aula', 'jenis' => 'aula', 'kapasitas' => 200]);

    Livewire::test(ManageRuangs::class)
        ->callAction(TestAction::make('edit')->table($r), ['aktif' => false, 'kapasitas' => 250])
        ->assertHasNoFormErrors();
    expect($r->refresh())->aktif->toBeFalse()->kapasitas->toBe(250);

    Livewire::test(ManageRuangs::class)->callAction(TestAction::make('delete')->table($r));
    expect(Ruang::query()->count())->toBe(0);
});

it('formulir karyawan menyimpan NIK 16 digit unik dan menolak yang salah', function () {
    Livewire::test(ManageKaryawans::class)
        ->callAction('create', ['nama' => 'Pak Satpam', 'nik' => '3471000000000201', 'jabatan' => 'Satpam', 'status_kepegawaian' => 'PTT', 'kontak' => '081200000201'])
        ->assertHasNoFormErrors();
    expect(Karyawan::query()->where('nik', '3471000000000201')->value('status_kepegawaian'))->toBe('PTT');

    Livewire::test(ManageKaryawans::class)
        ->callAction('create', ['nama' => 'Dobel', 'nik' => '3471000000000201'])
        ->assertHasFormErrors(['nik' => 'unique']);

    Livewire::test(ManageKaryawans::class)
        ->callAction('create', ['nama' => 'Pendek', 'nik' => '123'])
        ->assertHasFormErrors(['nik']);
});

it('ruang tertutup bagi guru', function () {
    $guru = User::factory()->create();
    $guru->assignRole(Peran::Guru->value);

    $this->actingAs($guru)->get(RuangResource::getUrl())->assertForbidden();
});

it('menu Impor memuat satu pulldown "Unduh template" berisi tujuh template', function () {
    $this->get(ImporResource::getUrl())->assertOk()
        ->assertSee('Unduh template')->assertSee('Template guru (GTT)')->assertSee('Template karyawan')
        ->assertSee('Template ruang')->assertSee('Template mata pelajaran')->assertSee('Template jam pelajaran')->assertSee('Template kalender pendidikan')->assertSee('Template jadwal (CSV)');
});
