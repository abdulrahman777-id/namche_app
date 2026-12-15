<?php

use App\Actions\Impor\AjukanPenerapanImpor;
use App\Actions\Impor\BuatPratinjauImpor;
use App\Actions\Jadwal\SimpanJadwalPelajaran;
use App\Enums\Agama;
use App\Enums\JenisImpor;
use App\Enums\Peran;
use App\Exceptions\BentrokJadwal;
use App\Filament\Resources\JadwalPelajarans\Pages\ManageJadwalPelajarans;
use App\Models\Guru;
use App\Models\Impor;
use App\Models\JadwalPelajaran;
use App\Models\MataPelajaran;
use App\Models\Rombel;
use App\Models\SesiPembelajaran;
use App\Models\Siswa;
use App\Models\User;
use App\Services\DataInduk\PemeriksaKelengkapanData;
use App\Services\Presensi\RosterSesi;
use Database\Seeders\PeranDanIzinSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\BerkasAsc;

require_once __DIR__.'/DasarJadwal.php';

beforeEach(function () {
    Storage::fake('local');
    $this->seed(PeranDanIzinSeeder::class);
    $this->d = siapkanJadwal();
    $this->agama = MataPelajaran::query()->create(['nama' => 'Pendidikan Agama']);
    $this->d['siti']->update(['agama' => 'islam']);
    $this->d['dewi']->update(['agama' => 'katolik']);
});

function jadwalAgama(array $d, Guru $guru, ?string $kelompok, array $ubah = []): array
{
    return $ubah + ['kelas_id' => $d['k1']->id, 'mata_pelajaran_id' => MataPelajaran::query()->where('nama', 'Pendidikan Agama')->value('id'), 'guru_id' => $guru->id, 'hari' => 1, 'jam_pelajaran_id' => $d['jam'][1]->id, 'kelompok_agama' => $kelompok];
}

it('Agama::cari mengenali penulisan Dapodik dan umum', function () {
    expect(Agama::cari('Islam'))->toBe(Agama::Islam)->and(Agama::cari('Katholik'))->toBe(Agama::Katolik)->and(Agama::cari('Kristen Protestan'))->toBe(Agama::Kristen)
        ->and(Agama::cari('Budha'))->toBe(Agama::Buddha)->and(Agama::cari('Khonghucu'))->toBe(Agama::Konghucu)->and(Agama::cari('Hindu'))->toBe(Agama::Hindu)
        ->and(Agama::cari('Kepercayaan'))->toBeNull()->and(Agama::cari(null))->toBeNull()->and(Agama::cari(''))->toBeNull();
});

it('satu kelas boleh punya beberapa guru agama pada jam yang sama untuk agama berbeda, tetapi tidak untuk agama sama atau jam biasa', function () {
    $simpan = app(SimpanJadwalPelajaran::class);
    $simpan->jalankan(jadwalAgama($this->d, $this->d['siti'], 'islam'));
    $simpan->jalankan(jadwalAgama($this->d, $this->d['dewi'], 'katolik'));
    expect(JadwalPelajaran::query()->count())->toBe(2);

    expect(fn () => $simpan->jalankan(jadwalAgama($this->d, $this->d['budi'], 'islam')))->toThrow(BentrokJadwal::class)
        ->and(fn () => $simpan->jalankan(jadwalAgama($this->d, $this->d['budi'], null)))->toThrow(BentrokJadwal::class);

    // Guru yang sama tetap tidak boleh mengajar dua kelompok pada jam yang sama.
    expect(fn () => $simpan->jalankan(jadwalAgama($this->d, $this->d['siti'], 'kristen')))->toThrow(BentrokJadwal::class);
});

it('baris biasa lalu baris agama pada jam yang sama ditolak; dua baris biasa ditolak basis data', function () {
    $simpan = app(SimpanJadwalPelajaran::class);
    $simpan->jalankan(jadwalAgama($this->d, $this->d['budi'], null));
    expect(fn () => $simpan->jalankan(jadwalAgama($this->d, $this->d['siti'], 'islam')))->toThrow(BentrokJadwal::class);

    expect(fn () => JadwalPelajaran::query()->create(jadwalAgama($this->d, $this->d['siti'], null)))->toThrow(QueryException::class);
});

it('form jadwal menyimpan kelompok agama', function () {
    $admin = User::factory()->create();
    $admin->assignRole(Peran::AdminTu->value);
    $this->actingAs($admin);

    Livewire::test(ManageJadwalPelajarans::class)
        ->callAction('create', jadwalAgama($this->d, $this->d['siti'], 'islam'))->assertHasNoFormErrors()
        ->callAction('create', jadwalAgama($this->d, $this->d['dewi'], 'katolik'))->assertHasNoFormErrors()
        ->callAction('create', jadwalAgama($this->d, $this->d['budi'], 'islam'))->assertHasFormErrors(['guru_id']);

    expect(JadwalPelajaran::query()->pluck('kelompok_agama')->sort()->values()->all())->toBe(['islam', 'katolik']);
});

it('daftar siswa sesi pelajaran agama hanya siswa seagama; sesi biasa semua siswa', function () {
    foreach ([['Ani', 'Islam'], ['Budi', 'Islam'], ['Cindy', 'Katholik'], ['Dedi', 'Kristen Protestan'], ['Eka', null]] as $i => [$nama, $agama]) {
        $s = Siswa::query()->create(['nama' => $nama, 'nisn' => '000000000'.$i, 'agama' => $agama, 'aktif' => true]);
        Rombel::query()->create(['kelas_id' => $this->d['k1']->id, 'siswa_id' => $s->id, 'tanggal_mulai' => '2026-07-13']);
    }
    $islam = JadwalPelajaran::query()->create(jadwalAgama($this->d, $this->d['siti'], 'islam'));
    $katolik = JadwalPelajaran::query()->create(jadwalAgama($this->d, $this->d['dewi'], 'katolik'));
    $biasa = JadwalPelajaran::query()->create(jadwalAgama($this->d, $this->d['budi'], null, ['hari' => 2]));
    $sesi = fn (JadwalPelajaran $j) => SesiPembelajaran::query()->create(['jadwal_pelajaran_id' => $j->id, 'kelas_id' => $this->d['k1']->id, 'tanggal' => '2026-12-07', 'guru_id_aktual' => $j->guru_id, 'status' => 'belum']);

    $roster = app(RosterSesi::class);
    expect($roster->siswa($sesi($islam))->pluck('nama')->all())->toBe(['Ani', 'Budi'])
        ->and($roster->siswa($sesi($katolik))->pluck('nama')->all())->toBe(['Cindy'])
        ->and($roster->siswa($sesi($biasa))->pluck('nama')->all())->toBe(['Ani', 'Budi', 'Cindy', 'Dedi', 'Eka']);

    $tanpa = collect(app(PemeriksaKelengkapanData::class)->periksa())->firstWhere('kode', 'siswa_tanpa_guru_agama');
    expect($tanpa['jumlah'])->toBe(2)->and($tanpa['contoh'])->toBe(['Dedi (Kristen, X E-1)', 'Eka (agama kosong, X E-1)']);
});

function impurAscAgama(array $guruNama): Impor
{
    $path = 'impor/asc-agama-'.uniqid().'.xml';
    BerkasAsc::buat(
        Storage::disk('local')->path($path),
        [1 => ['7:00', '7:45'], 2 => ['7:45', '8:30'], 3 => ['8:30', '9:15']],
        ['M3' => 'Pendidikan Agama', 'M1' => 'Matematika'],
        $guruNama,
        ['C1' => '10 E-1'],
        [['L1', 'M3', ['C1'], array_keys($guruNama)]],
        [['L1', 1, '10000']],
    );

    return app(BuatPratinjauImpor::class)->jalankan($path, 'asc.xml', JenisImpor::AscXml);
}

it('impor aSc membagi pelajaran agama per guru bila agama semua guru dikenal dan berbeda; impor ulang tidak menggandakan', function () {
    $impor = impurAscAgama(['G1' => 'Siti Aminah, S.Pd.I', 'G2' => 'Dewi Lestari']);
    expect($impor->ringkasan['baru'])->toBe(2)->and($impor->ringkasan['bermasalah'])->toBe(0)->and($impor->ringkasan['peringatan'])->toBe(0);

    app(AjukanPenerapanImpor::class)->jalankan($impor);
    expect(JadwalPelajaran::query()->orderBy('kelompok_agama')->get()->map(fn ($j) => [$j->guru->nama, $j->kelompok_agama])->all())
        ->toBe([['Siti Aminah', 'islam'], ['Dewi Lestari', 'katolik']]);

    $ulang = app(AjukanPenerapanImpor::class)->jalankan(impurAscAgama(['G1' => 'Siti Aminah, S.Pd.I', 'G2' => 'Dewi Lestari']))->refresh();
    expect($ulang->ringkasan['tetap'])->toBe(2)->and($ulang->ringkasan['baru'])->toBe(0)->and(JadwalPelajaran::query()->count())->toBe(2);
});

it('jadwal lama (satu guru, tanpa agama) diambil alih saat impor ulang setelah agama guru diisi', function () {
    $this->d['siti']->update(['agama' => null]);
    app(AjukanPenerapanImpor::class)->jalankan(impurAscAgama(['G1' => 'Siti Aminah', 'G2' => 'Dewi Lestari']));
    expect(JadwalPelajaran::query()->count())->toBe(1)->and(JadwalPelajaran::query()->first()->kelompok_agama)->toBeNull();
    $lamaId = JadwalPelajaran::query()->first()->id;

    $this->d['siti']->update(['agama' => 'islam']);
    $impor = impurAscAgama(['G1' => 'Siti Aminah', 'G2' => 'Dewi Lestari']);
    expect($impor->ringkasan['berubah'])->toBe(1)->and($impor->ringkasan['baru'])->toBe(1)->and($impor->ringkasan['bermasalah'])->toBe(0);
    app(AjukanPenerapanImpor::class)->jalankan($impor);

    expect(JadwalPelajaran::query()->count())->toBe(2)->and(JadwalPelajaran::query()->find($lamaId)->kelompok_agama)->toBe('islam');
});

it('guru dengan agama sama atau tanpa agama: tidak dibagi, hanya guru pertama dan ada peringatan', function () {
    $this->d['dewi']->update(['agama' => 'islam']);
    $impor = impurAscAgama(['G1' => 'Siti Aminah', 'G2' => 'Dewi Lestari']);

    expect($impor->ringkasan['baru'])->toBe(1)->and(collect($impor->masalah)->pluck('pesan')->join(' '))->toContain('agama yang sama');
    app(AjukanPenerapanImpor::class)->jalankan($impor);
    expect(JadwalPelajaran::query()->sole()->kelompok_agama)->toBeNull();
});

it('kelengkapan: guru pelajaran agama tanpa agama dan agama siswa yang tidak dikenal dilaporkan', function () {
    $this->d['budi']->update(['agama' => null]);
    JadwalPelajaran::query()->create(jadwalAgama($this->d, $this->d['budi'], null));
    Siswa::query()->create(['nama' => 'Fani', 'nisn' => '0000000099', 'agama' => 'Aliran X', 'aktif' => true]);

    $hasil = collect(app(PemeriksaKelengkapanData::class)->periksa());
    expect($hasil->firstWhere('kode', 'guru_agama_kosong')['contoh'])->toBe(['Budi Santoso'])
        ->and($hasil->firstWhere('kode', 'siswa_agama_tak_dikenal')['contoh'])->toBe(['Fani']);
});
