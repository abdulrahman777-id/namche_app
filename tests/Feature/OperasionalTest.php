<?php

use App\Enums\KejadianWa;
use App\Models\NotifikasiWa;
use App\Services\Fonnte\AntreanWa;
use App\Services\Operasional\PemeriksaKesehatan;
use App\Services\PengaturanSekolah;
use Database\Seeders\PeranDanIzinSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

require_once __DIR__.'/Wa/DasarWa.php';

beforeEach(function () {
    $this->seed(PeranDanIzinSeeder::class);
    $this->d = siapkanIzin(); // Senin 7 Des 2026 08:00
    Cache::flush();
});

afterEach(fn () => Carbon::setTestNow());

$status = fn (string $nama, bool $perangkat = false) => app(PemeriksaKesehatan::class)->periksa($perangkat)[$nama];

describe('pemeriksaan kesehatan', function () use ($status) {
    it('basis data dan disk sehat', function () use ($status) {
        expect($status('database')['status'])->toBe('ok')->and($status('disk')['status'])->toBeIn(['ok', 'peringatan']);
    });

    it('penjadwal: belum ada detak = peringatan, detak segar = ok, detak basi = gagal', function () use ($status) {
        expect($status('penjadwal')['status'])->toBe('peringatan');

        PemeriksaKesehatan::catatDetak();
        expect($status('penjadwal')['status'])->toBe('ok');

        waktuUji(SENIN_UJI, '08:10:00');
        expect($status('penjadwal'))->toMatchArray(['status' => 'gagal'])->and($status('penjadwal')['pesan'])->toContain('cron');
    });

    it('antrean: pekerjaan menumpuk lama = gagal', function () use ($status) {
        DB::table('jobs')->insert(['queue' => 'default', 'payload' => '{}', 'attempts' => 0, 'available_at' => now()->subHour()->timestamp, 'created_at' => now()->subHour()->timestamp]);

        expect($status('antrean')['status'])->toBe('gagal')->and($status('antrean')['pesan'])->toContain('supervisor');
    });

    it('antrean: pesan WhatsApp tertunda saat integrasi siap = peringatan', function () use ($status) {
        aktifkanWa();
        app(AntreanWa::class)->antre(KejadianWa::Alpa, '081234567890', ['nama_siswa' => 'X'])->update(['dijadwalkan_pada' => now()->subHour()]);

        expect($status('antrean')['status'])->toBe('peringatan');
    });

    it('pekerjaan gagal 24 jam terakhir = peringatan', function () use ($status) {
        expect($status('pekerja_gagal')['status'])->toBe('ok');

        DB::table('failed_jobs')->insert(['uuid' => 'u1', 'connection' => 'database', 'queue' => 'default', 'payload' => '{}', 'exception' => 'x', 'failed_at' => now()->subHours(2)]);
        expect($status('pekerja_gagal')['status'])->toBe('peringatan');
    });

    it('sesi hari ini: ada jadwal tetapi tidak ada sesi setelah 06:00 = gagal', function () use ($status) {
        DB::table('sesi_pembelajaran')->delete();
        expect($status('sesi_hari_ini')['status'])->toBe('gagal');

        waktuUji(SENIN_UJI, '05:00:00');
        expect($status('sesi_hari_ini')['status'])->toBe('ok');

        waktuUji('2026-12-06', '09:00:00'); // Minggu
        expect($status('sesi_hari_ini')['status'])->toBe('ok');
    });

    it('whatsapp: tanpa token peringatan; perangkat putus gagal; terhubung ok', function () use ($status) {
        expect($status('whatsapp')['status'])->toBe('peringatan');

        aktifkanWa(['api.fonnte.com/device' => Http::response(['status' => true, 'device_status' => 'disconnect'])]);
        expect($status('whatsapp', true)['status'])->toBe('gagal');

        aktifkanWa(['api.fonnte.com/device' => Http::response(['status' => true, 'device_status' => 'connect', 'quota' => '40'])]);
        expect($status('whatsapp', true))->toMatchArray(['status' => 'ok'])->and($status('whatsapp', true)['pesan'])->toContain('kuota 40');
    });

    it('perintah mengembalikan kode keluar sesuai status dan dapat menghasilkan JSON', function () {
        PemeriksaKesehatan::catatDetak();
        $this->artisan('kesehatan:periksa')->assertSuccessful();

        DB::table('jobs')->insert(['queue' => 'default', 'payload' => '{}', 'attempts' => 0, 'available_at' => 1, 'created_at' => now()->subHours(2)->timestamp]);
        $this->artisan('kesehatan:periksa', ['--json' => true])->assertFailed();
        Artisan::call('kesehatan:periksa', ['--json' => true]);
        $json = json_decode(Artisan::output(), true);
        expect($json['status'])->toBe('gagal')->and($json['pemeriksaan'])->toHaveKeys(['database', 'penjadwal', 'antrean', 'whatsapp', 'disk']);
    });

    it('pemeriksaan dan pembersihan terdaftar di scheduler', function () {
        Artisan::call('schedule:list');
        $keluaran = Artisan::output();

        expect($keluaran)->toContain('detak-penjadwal')->toContain('kesehatan:periksa')->toContain('data:bersihkan');
    });
});

describe('retensi data', function () {
    it('menghapus log WhatsApp lama dan kode kedaluwarsa, mempertahankan yang baru, menunggu, dan data akademik', function () {
        $buat = fn (string $status, int $umurHari) => tap(NotifikasiWa::query()->create([
            'kejadian' => 'alpa', 'target' => '6281234567890', 'pesan' => 'x', 'status' => $status, 'dijadwalkan_pada' => now()->subDays($umurHari),
        ]), fn ($n) => $n->forceFill(['updated_at' => now()->subDays($umurHari)])->saveQuietly());
        $lamaTerkirim = $buat('terkirim', 100);
        $lamaGagal = $buat('gagal', 95);
        $lamaMenunggu = $buat('menunggu', 100);
        $baru = $buat('terkirim', 10);
        DB::table('verifikasi_wa')->insert(['user_id' => $this->d['userOrtuAni']->id, 'no_wa' => '6281', 'kode_hash' => 'x', 'kedaluwarsa_pada' => now()->subDays(3), 'created_at' => now(), 'updated_at' => now()]);
        $sesi = DB::table('sesi_pembelajaran')->count();
        $audit = DB::table('audit_log')->count();

        $this->artisan('data:bersihkan')->assertSuccessful();

        expect(NotifikasiWa::query()->pluck('id')->sort()->values()->all())->toBe(collect([$lamaMenunggu->id, $baru->id])->sort()->values()->all())
            ->and(DB::table('verifikasi_wa')->count())->toBe(0)
            ->and(DB::table('sesi_pembelajaran')->count())->toBe($sesi)->and(DB::table('audit_log')->count())->toBe($audit);
    });

    it('retensi mengikuti pengaturan dan tidak kurang dari 7 hari', function () {
        app(PengaturanSekolah::class)->simpan('wa.retensi_hari', '30');
        $n = NotifikasiWa::query()->create(['kejadian' => 'alpa', 'target' => '6281234567890', 'pesan' => 'x', 'status' => 'terkirim', 'dijadwalkan_pada' => now()]);
        $n->forceFill(['updated_at' => now()->subDays(40)])->saveQuietly();

        $this->artisan('data:bersihkan')->assertSuccessful();
        expect(NotifikasiWa::count())->toBe(0);

        $m = NotifikasiWa::query()->create(['kejadian' => 'alpa', 'target' => '6281234567890', 'pesan' => 'x', 'status' => 'terkirim', 'dijadwalkan_pada' => now()]);
        $m->forceFill(['updated_at' => now()->subDays(3)])->saveQuietly();
        $this->artisan('data:bersihkan', ['--retensi-wa' => 1])->assertSuccessful(); // dipaksa minimal 7 hari
        expect(NotifikasiWa::count())->toBe(1);
    });
});
