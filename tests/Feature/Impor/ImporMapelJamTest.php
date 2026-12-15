<?php

use App\Actions\Impor\AjukanPenerapanImpor;
use App\Actions\Impor\BuatPratinjauImpor;
use App\Enums\JenisImpor;
use App\Enums\Peran;
use App\Imports\Dapodik\NamaKolom;
use App\Imports\Dapodik\PembacaDapodik;
use App\Imports\JamPelajaran\TemplateJamPelajaran;
use App\Imports\MataPelajaran\TemplateMataPelajaran;
use App\Models\Impor;
use App\Models\JamPelajaran;
use App\Models\MataPelajaran;
use App\Models\User;
use Database\Seeders\PeranDanIzinSeeder;
use Illuminate\Support\Facades\Storage;
use Tests\Support\BerkasTemplate;

beforeEach(function () {
    Storage::fake('local');
    $this->seed(PeranDanIzinSeeder::class);
});

function pratinjauMj(JenisImpor $jenis, array $kolom, array $baris): Impor
{
    $path = 'impor/'.$jenis->value.'-'.uniqid().'.xlsx';
    BerkasTemplate::buat(Storage::disk('local')->path($path), $kolom, $baris);

    return app(BuatPratinjauImpor::class)->jalankan($path, $jenis->value.'.xlsx', $jenis);
}

function terapkanMj(Impor $impor): Impor
{
    return app(AjukanPenerapanImpor::class)->jalankan($impor)->refresh();
}

function mapelBaris(string $nama, ?string $kode = null, ?string $asc = null): array
{
    return ['Kode' => $kode, 'Nama Mata Pelajaran' => $nama, 'Kode aSc' => $asc];
}

function jamBaris(mixed $urutan, mixed $mulai, mixed $selesai, ?string $jenis = null, ?string $ket = null, ?string $hari = null): array
{
    return ['Jam ke-' => $urutan, 'Hari' => $hari, 'Jenis' => $jenis, 'Jam Mulai' => $mulai, 'Jam Selesai' => $selesai, 'Keterangan' => $ket];
}

function pesanMj(Impor $impor): string
{
    return collect($impor->masalah)->pluck('pesan')->join(' | ');
}

describe('impor mata pelajaran', function () {
    it('pratinjau tidak menyimpan; terapkan menyimpan, dan impor ulang tidak membuat ganda', function () {
        $baris = [mapelBaris('Matematika (Umum)', 'MTK', 'mat'), mapelBaris('Informatika', null, null)];
        $impor = pratinjauMj(JenisImpor::MataPelajaran, TemplateMataPelajaran::KOLOM, $baris);

        expect($impor->ringkasan['baru'])->toBe(2)->and(MataPelajaran::query()->count())->toBe(0);

        terapkanMj($impor);
        expect(MataPelajaran::query()->count())->toBe(2)->and(MataPelajaran::query()->where('nama', 'Matematika (Umum)')->first())->kode->toBe('MTK')->kode_asc->toBe('mat');

        $ulang = terapkanMj(pratinjauMj(JenisImpor::MataPelajaran, TemplateMataPelajaran::KOLOM, [mapelBaris('Matematika (Umum)', 'MTK', 'mat'), mapelBaris('Informatika')]));
        expect($ulang->ringkasan['tetap'])->toBe(2)->and(MataPelajaran::query()->count())->toBe(2);

        $ubah = terapkanMj(pratinjauMj(JenisImpor::MataPelajaran, TemplateMataPelajaran::KOLOM, [mapelBaris('Informatika', 'INF')]));
        expect($ubah->ringkasan['berubah'])->toBe(1)->and(MataPelajaran::query()->where('nama', 'Informatika')->first()->kode)->toBe('INF');
    });

    it('menolak nama kosong atau ganda dan kode ganda atau milik mata pelajaran lain', function () {
        MataPelajaran::query()->create(['nama' => 'Fisika', 'kode' => 'FIS']);
        $impor = pratinjauMj(JenisImpor::MataPelajaran, TemplateMataPelajaran::KOLOM, [
            mapelBaris('Kimia', 'KIM'),
            mapelBaris('', 'X1', null) + ['Kode' => 'X1'],
            mapelBaris('kimia', 'KIM2'),
            mapelBaris('Biologi', 'KIM'),
            mapelBaris('Sejarah', 'fis'),
        ]);

        $pesan = pesanMj($impor);
        expect($impor->ringkasan['baru'])->toBe(1)->and($impor->ringkasan['bermasalah'])->toBe(4)
            ->and($pesan)->toContain('Nama mata pelajaran kosong')->toContain('lebih dari sekali')->toContain('Kode KIM muncul lebih dari sekali')
            ->toContain('sudah dipakai mata pelajaran "Fisika"');
    });
});

describe('impor jam pelajaran', function () {
    it('menyimpan jam pelajaran dan istirahat; format waktu teks, titik, pecahan Excel, dan detik dikenali', function () {
        $impor = pratinjauMj(JenisImpor::JamPelajaran, TemplateJamPelajaran::KOLOM, [
            jamBaris(1, '07:00', '07:45'),
            jamBaris(2, '7.45', '08:30', 'Pelajaran'),
            jamBaris(3, 8.5 / 24, '08:45', 'istirahat', 'Istirahat 1'),
            jamBaris('04', '08:45:00', '09:30'),
        ]);
        expect($impor->ringkasan['baru'])->toBe(4)->and(JamPelajaran::query()->count())->toBe(0);

        terapkanMj($impor);
        $jam = JamPelajaran::query()->orderBy('urutan')->get();
        expect($jam->pluck('urutan')->all())->toBe([1, 2, 3, 4])
            ->and($jam[0]->mulai())->toBe('07:00')->and($jam[1]->mulai())->toBe('07:45')->and($jam[2]->mulai())->toBe('08:30')
            ->and($jam[2]->jenis)->toBe('istirahat')->and($jam[2]->label)->toBe('Istirahat 1')->and($jam[3]->jenis)->toBe('pelajaran');
    });

    it('impor ulang tidak menggandakan, dan menggeser seluruh jam sekaligus tidak ditolak jam lama', function () {
        terapkanMj(pratinjauMj(JenisImpor::JamPelajaran, TemplateJamPelajaran::KOLOM, [jamBaris(1, '07:00', '07:45'), jamBaris(2, '07:45', '08:30')]));

        $sama = terapkanMj(pratinjauMj(JenisImpor::JamPelajaran, TemplateJamPelajaran::KOLOM, [jamBaris(1, '07:00', '07:45'), jamBaris(2, '07:45', '08:30')]));
        expect($sama->ringkasan['tetap'])->toBe(2)->and(JamPelajaran::query()->count())->toBe(2);

        $geser = terapkanMj(pratinjauMj(JenisImpor::JamPelajaran, TemplateJamPelajaran::KOLOM, [jamBaris(1, '07:10', '07:55'), jamBaris(2, '07:55', '08:40')]));
        expect($geser->ringkasan['berubah'])->toBe(2)->and($geser->ringkasan['bermasalah'])->toBe(0)
            ->and(JamPelajaran::query()->where('urutan', 2)->first()->mulai())->toBe('07:55');
    });

    it('menolak jam yang tumpang tindih dengan berkas sendiri atau dengan jam lain yang tidak ada di berkas', function () {
        JamPelajaran::query()->create(['urutan' => 9, 'jam_mulai' => '12:00', 'jam_selesai' => '12:45', 'jenis' => 'pelajaran']);

        $impor = pratinjauMj(JenisImpor::JamPelajaran, TemplateJamPelajaran::KOLOM, [
            jamBaris(1, '07:00', '07:45'),
            jamBaris(2, '07:30', '08:15'),
            jamBaris(3, '12:30', '13:00'),
        ]);

        expect($impor->ringkasan['baru'])->toBe(0)->and($impor->ringkasan['bermasalah'])->toBe(3)
            ->and(pesanMj($impor))->toContain('Tumpang tindih dengan jam ke-2')->toContain('Tumpang tindih dengan jam ke-9 (12:00–12:45, Setiap hari)');
    });

    it('menolak nomor ganda, nomor di luar 0-20, jenis asing, jam kosong, dan jam selesai sebelum mulai', function () {
        $impor = pratinjauMj(JenisImpor::JamPelajaran, TemplateJamPelajaran::KOLOM, [
            jamBaris(1, '07:00', '07:45'),
            jamBaris(1, '08:00', '08:45'),
            jamBaris(21, '09:00', '09:45'),
            jamBaris(5, '09:00', '09:45', 'olahraga'),
            jamBaris(6, '10:00', null),
            jamBaris(7, '11:00', '10:00'),
            jamBaris('x', '11:00', '12:00'),
        ]);

        $pesan = pesanMj($impor);
        expect($impor->ringkasan['baru'])->toBe(1)->and($impor->ringkasan['bermasalah'])->toBe(6)
            ->and($pesan)->toContain('bertabrakan dengan baris lain di berkas')->toContain('harus angka bulat 0-20')->toContain('Jenis "olahraga" tidak dikenal')
            ->toContain('format HH:MM')->toContain('Jam selesai harus setelah jam mulai');
    });

    it('NamaKolom::waktu membaca berbagai bentuk dan menolak yang salah', function () {
        expect(NamaKolom::waktu('07:00'))->toBe('07:00')->and(NamaKolom::waktu('7:05'))->toBe('07:05')->and(NamaKolom::waktu('7.30'))->toBe('07:30')
            ->and(NamaKolom::waktu(0.5))->toBe('12:00')->and(NamaKolom::waktu(new DateTimeImmutable('1899-12-30 13:15')))->toBe('13:15')
            ->and(NamaKolom::waktu('24:00'))->toBeNull()->and(NamaKolom::waktu('7:75'))->toBeNull()->and(NamaKolom::waktu('pagi'))->toBeNull()->and(NamaKolom::waktu(null))->toBeNull();
    });
});

describe('template mata pelajaran dan jam pelajaran', function () {
    it('dapat diunduh Admin/TU dan dibaca importer (kosong)', function () {
        $admin = User::factory()->create();
        $admin->assignRole(Peran::AdminTu->value);

        foreach ([['template-mata-pelajaran', 'template-mata-pelajaran.xlsx', TemplateMataPelajaran::class, JenisImpor::MataPelajaran], ['template-jam-pelajaran', 'template-jam-pelajaran.xlsx', TemplateJamPelajaran::class, JenisImpor::JamPelajaran]] as [$rute, $nama, $kelas, $jenis]) {
            $this->actingAs($admin)->get('/alat/'.$rute)->assertOk()->assertDownload($nama);

            $path = tempnam(sys_get_temp_dir(), 'tpl').'.xlsx';
            app($kelas)->tulis($path);
            expect(iterator_to_array(app(PembacaDapodik::class)->baris($path, $jenis)))->toBe([]);
            unlink($path);
        }
    });

    it('template jam memuat dropdown jenis, validasi jam HH:MM, dan format teks untuk kolom jam', function () {
        $path = tempnam(sys_get_temp_dir(), 'tpl').'.xlsx';
        app(TemplateJamPelajaran::class)->tulis($path);
        $zip = new ZipArchive;
        $zip->open($path);
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        unlink($path);

        expect($sheet)->toContain('<dataValidations count="5">')->toContain('Pelajaran,Istirahat,Kegiatan')->toContain('type="whole" operator="between"')
            ->toContain('type="custom"')->toContain('FIND(&quot;:&quot;,D6)')->toContain('FIND(&quot;:&quot;,E6)')->toContain('sqref="C6:C505"')
            ->and($sheet)->toMatch('/<col style="\d+" min="4" max="4"/');
    });
});
