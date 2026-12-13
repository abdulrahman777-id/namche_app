<?php

use App\Actions\Impor\AjukanPenerapanImpor;
use App\Actions\Impor\BuatPratinjauImpor;
use App\Enums\JenisImpor;
use App\Enums\Peran;
use App\Filament\Resources\HariLiburs\Pages\ManageHariLiburs;
use App\Filament\Resources\KalenderAkademiks\KalenderAkademikResource;
use App\Filament\Resources\KalenderAkademiks\Pages\ManageKalenderAkademiks;
use App\Imports\Dapodik\PembacaDapodik;
use App\Imports\Kalender\TemplateKalender;
use App\Models\HariLibur;
use App\Models\Impor;
use App\Models\KalenderAkademik;
use App\Models\User;
use Database\Seeders\PeranDanIzinSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\BerkasTemplate;

beforeEach(function () {
    Storage::fake('local');
    $this->seed(PeranDanIzinSeeder::class);
    Filament::setCurrentPanel('admin');
    $this->tu = User::factory()->create();
    $this->tu->assignRole(Peran::AdminTu->value);
});

function pratinjauKaldik(array $baris): Impor
{
    $path = 'impor/kaldik-'.uniqid().'.xlsx';
    BerkasTemplate::buat(Storage::disk('local')->path($path), TemplateKalender::KOLOM, $baris);

    return app(BuatPratinjauImpor::class)->jalankan($path, 'kaldik.xlsx', JenisImpor::Kalender);
}

function terapkanKaldik(Impor $impor): Impor
{
    return app(AjukanPenerapanImpor::class)->jalankan($impor)->refresh();
}

function barisKaldik(string $mulai, ?string $selesai, string $nama, string $jenis, ?string $kbm = null): array
{
    return ['Tanggal Mulai' => $mulai, 'Tanggal Selesai' => $selesai, 'Kegiatan' => $nama, 'Jenis' => $jenis, 'Meniadakan KBM' => $kbm];
}

function tanggalLibur(): array
{
    return HariLibur::query()->orderBy('tanggal')->get()->map(fn ($h) => $h->tanggal->toDateString())->all();
}

describe('impor kalender pendidikan', function () {
    it('pratinjau tidak menyimpan; terapkan menyimpan entri dan menjabarkan libur per hari kerja', function () {
        $impor = pratinjauKaldik([
            barisKaldik('01-07-2026', '10-07-2026', 'Libur Akhir Tahun Ajaran 2025/2026', 'Libur'),
            barisKaldik('17-08-2026', null, 'Hari Proklamasi Kemerdekaan RI', 'Libur'),
            barisKaldik('06-02-2027', null, 'Tahun Baru Imlek', 'Libur'),
            barisKaldik('10-09-2026', '18-09-2026', 'Asesmen Sumatif Tengah Semester Gasal', 'Kegiatan'),
            barisKaldik('27-10-2026', null, 'HUT ke-77 SMAN 6 Yogyakarta', 'Kegiatan', 'Tidak'),
        ]);
        expect($impor->ringkasan['baru'])->toBe(5)->and(KalenderAkademik::query()->count())->toBe(0)->and(HariLibur::query()->count())->toBe(0);

        terapkanKaldik($impor);

        // 1-10 Juli 2026 (Rabu-Jumat, Senin-Jumat) = 8 hari kerja; Sabtu/Ahad dilewati. Libur satu hari di Sabtu tetap dicatat.
        expect(KalenderAkademik::query()->count())->toBe(5)
            ->and(tanggalLibur())->toBe(['2026-07-01', '2026-07-02', '2026-07-03', '2026-07-06', '2026-07-07', '2026-07-08', '2026-07-09', '2026-07-10', '2026-08-17', '2027-02-06'])
            ->and(HariLibur::query()->whereDate('tanggal', '2026-08-17')->first()->keterangan)->toBe('Hari Proklamasi Kemerdekaan RI');
        $rentang = KalenderAkademik::query()->where('nama', 'like', 'Libur Akhir%')->first();
        expect($rentang->tanggal_selesai->toDateString())->toBe('2026-07-10')->and($rentang->meniadakan_kbm)->toBeTrue()
            ->and(KalenderAkademik::query()->where('nama', 'like', 'Asesmen%')->first()->meniadakan_kbm)->toBeFalse();
    });

    it('kegiatan yang meniadakan KBM ikut diliburkan; impor ulang tidak menggandakan dan perubahan memperbarui hari libur', function () {
        $baris = [barisKaldik('10-09-2026', '14-09-2026', 'Asesmen Sumatif', 'Kegiatan', 'Ya'), barisKaldik('11-12-2026', null, 'Koordinasi Wali Kelas', 'Kegiatan')];
        terapkanKaldik(pratinjauKaldik($baris));
        expect(tanggalLibur())->toBe(['2026-09-10', '2026-09-11', '2026-09-14']);

        $ulang = terapkanKaldik(pratinjauKaldik([barisKaldik('10-09-2026', '14-09-2026', 'asesmen sumatif', 'kegiatan', 'ya'), $baris[1]]));
        expect($ulang->ringkasan['berubah'])->toBe(1)->and(KalenderAkademik::query()->count())->toBe(2)->and(HariLibur::query()->count())->toBe(3);

        $sama = terapkanKaldik(pratinjauKaldik([barisKaldik('10-09-2026', '14-09-2026', 'asesmen sumatif', 'kegiatan', 'ya'), $baris[1]]));
        expect($sama->ringkasan['tetap'])->toBe(2);

        $persingkat = terapkanKaldik(pratinjauKaldik([barisKaldik('10-09-2026', '11-09-2026', 'asesmen sumatif', 'Kegiatan', 'Ya')]));
        expect($persingkat->ringkasan['berubah'])->toBe(1)->and(tanggalLibur())->toBe(['2026-09-10', '2026-09-11']);

        $tidak = terapkanKaldik(pratinjauKaldik([barisKaldik('10-09-2026', '11-09-2026', 'asesmen sumatif', 'Kegiatan', 'Tidak')]));
        expect($tidak->ringkasan['berubah'])->toBe(1)->and(HariLibur::query()->count())->toBe(0);
    });

    it('hari libur manual tidak ditimpa dan tidak ikut terhapus', function () {
        HariLibur::query()->create(['tanggal' => '2026-08-17', 'keterangan' => 'Manual']);
        terapkanKaldik(pratinjauKaldik([barisKaldik('17-08-2026', null, 'Hari Proklamasi', 'Libur')]));

        $h = HariLibur::query()->whereDate('tanggal', '2026-08-17')->first();
        expect($h->keterangan)->toBe('Manual')->and($h->kalender_id)->toBeNull();
    });

    it('menolak tanggal tak terbaca, selesai sebelum mulai, jenis asing, nama kosong, dan duplikat', function () {
        $impor = pratinjauKaldik([
            barisKaldik('17-08-2026', null, 'Valid', 'Libur'),
            barisKaldik('bukan tanggal', null, 'A', 'Libur'),
            barisKaldik('10-09-2026', '01-09-2026', 'B', 'Kegiatan'),
            barisKaldik('10-09-2026', null, 'C', 'Ujian'),
            barisKaldik('10-09-2026', null, '', 'Libur'),
            barisKaldik('17-08-2026', null, 'valid', 'Libur'),
            barisKaldik('10-09-2026', null, 'D', 'Kegiatan', 'mungkin'),
        ]);

        $pesan = collect($impor->masalah)->pluck('pesan')->join(' | ');
        expect($impor->ringkasan['baru'])->toBe(2)->and($impor->ringkasan['bermasalah'])->toBe(5)->and($impor->ringkasan['peringatan'])->toBe(1)
            ->and($pesan)->toContain('tidak terbaca')->toContain('setelah tanggal mulai')->toContain('Jenis "Ujian" tidak dikenal')
            ->toContain('Nama kegiatan kosong')->toContain('lebih dari sekali')->toContain('dianggap Tidak');
    });
});

describe('halaman kalender akademik', function () {
    it('Admin/TU menambah, mengubah, dan menghapus entri; hari libur mengikuti', function () {
        Livewire::actingAs($this->tu)->test(ManageKalenderAkademiks::class)
            ->callAction('create', ['nama' => 'Libur Awal Ramadhan', 'tanggal_mulai' => '2027-02-08', 'tanggal_selesai' => '2027-02-09', 'jenis' => 'libur'])
            ->assertHasNoActionErrors();
        $entri = KalenderAkademik::query()->firstOrFail();
        expect(tanggalLibur())->toBe(['2027-02-08', '2027-02-09']);

        Livewire::actingAs($this->tu)->test(ManageKalenderAkademiks::class)
            ->callAction(TestAction::make('edit')->table($entri), ['nama' => 'Libur Awal Ramadhan', 'tanggal_mulai' => '2027-02-08', 'tanggal_selesai' => '2027-02-10', 'jenis' => 'libur'])
            ->assertHasNoActionErrors();
        expect(tanggalLibur())->toBe(['2027-02-08', '2027-02-09', '2027-02-10']);

        Livewire::actingAs($this->tu)->test(ManageKalenderAkademiks::class)
            ->callAction(TestAction::make('delete')->table($entri))->assertHasNoActionErrors();
        expect(KalenderAkademik::query()->count())->toBe(0)->and(HariLibur::query()->count())->toBe(0);
    });

    it('tanggal selesai tidak boleh sebelum tanggal mulai', function () {
        Livewire::actingAs($this->tu)->test(ManageKalenderAkademiks::class)
            ->callAction('create', ['nama' => 'X', 'tanggal_mulai' => '2027-02-08', 'tanggal_selesai' => '2027-02-01', 'jenis' => 'libur'])
            ->assertHasActionErrors(['tanggal_selesai']);
    });

    it('hari libur dari kalender tidak dapat dibatalkan manual, yang manual tetap bisa', function () {
        terapkanKaldik(pratinjauKaldik([barisKaldik('17-08-2026', null, 'Hari Proklamasi', 'Libur')]));
        $manual = HariLibur::query()->create(['tanggal' => '2026-12-31', 'keterangan' => 'Manual']);
        $kal = HariLibur::query()->whereDate('tanggal', '2026-08-17')->firstOrFail();

        Livewire::actingAs($this->tu)->test(ManageHariLiburs::class)
            ->assertActionHidden(TestAction::make('batalkan')->table($kal))
            ->assertActionVisible(TestAction::make('batalkan')->table($manual));
    });

    it('template dapat diunduh Admin/TU dan dibaca importer; guru tidak boleh membuka halaman kalender', function () {
        $this->actingAs($this->tu)->get('/alat/template-kalender-pendidikan')->assertOk()->assertDownload('template-kalender-pendidikan.xlsx');

        $path = tempnam(sys_get_temp_dir(), 'tpl').'.xlsx';
        app(TemplateKalender::class)->tulis($path);
        expect(iterator_to_array(app(PembacaDapodik::class)->baris($path, JenisImpor::Kalender)))->toBe([]);
        unlink($path);

        $guru = User::factory()->create();
        $guru->assignRole(Peran::Guru->value);
        $this->actingAs($guru)->get(KalenderAkademikResource::getUrl())->assertForbidden();
    });
});
