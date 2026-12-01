<?php

namespace App\Services\Fonnte;

use App\Actions\Akun\GantiPasswordAction;
use App\Actions\Audit\CatatAudit;
use App\Enums\Hubungan;
use App\Enums\KejadianWa;
use App\Enums\Peran;
use App\Jobs\KirimNotifikasiWaJob;
use App\Models\OrangTua;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Orang tua mengatur ulang password sendiri dengan kode 6 digit yang dikirim ke nomor WhatsApp TERVERIFIKASI.
 * Tidak membocorkan apakah akun ada: respons permintaan selalu sama. Kode berlaku 10 menit, 5 kali salah mematikan kode,
 * jeda 1 menit dan maksimal 5 permintaan per jam per akun, serta batas per IP.
 */
class ResetPasswordWa
{
    public const BERLAKU_MENIT = 10;

    public const MAKS_SALAH = 5;

    public const JEDA_DETIK = 60;

    public const MAKS_PER_JAM = 5;

    public const MAKS_PER_IP = 15; // permintaan + percobaan per 15 menit

    public function __construct(private PengaturanFonnte $pengaturan, private AntreanWa $antrean, private CatatAudit $audit) {}

    /** Selalu kembali tanpa galat bila akun tidak ada/tidak memenuhi syarat (pesan ke pengguna sama). @throws ValidationException */
    public function minta(string $identitas, string $ip): void
    {
        $this->batasIp($ip);

        $user = $this->cariOrangTua($identitas);
        $nomor = $user ? $this->nomorTerverifikasi($user) : null;
        if ($user === null || $nomor === null || ! $this->pengaturan->siapKirim()) {
            return;
        }

        $terakhir = DB::table('reset_password_wa')->where('user_id', $user->id)->latest('id')->first();
        if ($terakhir && Carbon::parse($terakhir->created_at)->gt(now()->subSeconds(self::JEDA_DETIK))) {
            return;
        }
        if (DB::table('reset_password_wa')->where('user_id', $user->id)->where('created_at', '>', now()->subHour())->count() >= self::MAKS_PER_JAM) {
            return;
        }

        $kode = (string) random_int(100000, 999999);

        DB::transaction(function () use ($user, $nomor, $kode) {
            // Kode lama dimatikan (baris tetap ada agar batas per jam menghitung semua permintaan).
            DB::table('reset_password_wa')->where('user_id', $user->id)->where('kedaluwarsa_pada', '>', now())->update(['kedaluwarsa_pada' => now()]);
            DB::table('reset_password_wa')->insert([
                'user_id' => $user->id, 'no_wa' => $nomor, 'kode_hash' => $this->hash($kode),
                'kedaluwarsa_pada' => now()->addMinutes(self::BERLAKU_MENIT), 'created_at' => now(), 'updated_at' => now(),
            ]);
            $this->antrean->antre(KejadianWa::ResetPassword, $nomor, ['kode' => $kode]);
        });

        KirimNotifikasiWaJob::dispatch();
    }

    /** @throws ValidationException */
    public function ubah(string $identitas, string $kode, string $passwordBaru, string $ip): void
    {
        $this->batasIp($ip);

        if (mb_strlen($passwordBaru) < GantiPasswordAction::MIN_KARAKTER) {
            throw ValidationException::withMessages(['passwordBaru' => 'Password baru minimal '.GantiPasswordAction::MIN_KARAKTER.' karakter.']);
        }

        $gagal = ValidationException::withMessages(['kode' => 'Kode salah atau sudah kedaluwarsa. Minta kode baru bila perlu.']);

        $user = $this->cariOrangTua($identitas);
        if ($user === null) {
            throw $gagal;
        }
        if (Str::lower($passwordBaru) === Str::lower((string) $user->username)) {
            throw ValidationException::withMessages(['passwordBaru' => 'Password tidak boleh sama dengan username.']);
        }

        $baris = DB::table('reset_password_wa')->where('user_id', $user->id)->latest('id')->first();
        if ($baris === null || now()->gt($baris->kedaluwarsa_pada) || $baris->salah >= self::MAKS_SALAH) {
            throw $gagal;
        }

        $kode = preg_replace('/\D+/', '', $kode) ?? '';
        if (! hash_equals($baris->kode_hash, $this->hash($kode))) {
            DB::table('reset_password_wa')->where('id', $baris->id)->increment('salah');
            throw $gagal;
        }

        DB::transaction(function () use ($user, $passwordBaru) {
            $user->forceFill(['password' => $passwordBaru, 'must_change_password' => false, 'remember_token' => Str::random(60)])->save();
            DB::table('reset_password_wa')->where('user_id', $user->id)->delete();

            // Keluarkan semua sesi lama (mis. perangkat yang dipakai orang lain).
            if (config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
            }

            $this->audit->jalankan('password.reset_wa', $user, null, null, null, $user->id);
        });
    }

    /** Kode berlaku dan masih dapat dicoba (untuk menampilkan langkah kedua). */
    private function batasIp(string $ip): void
    {
        $kunci = 'reset-wa-ip|'.$ip;
        if (RateLimiter::tooManyAttempts($kunci, self::MAKS_PER_IP)) {
            throw ValidationException::withMessages(['identitas' => 'Terlalu banyak percobaan. Coba lagi dalam beberapa menit.']);
        }
        RateLimiter::hit($kunci, 900);
    }

    /** Hanya akun orang tua (bukan siswa/guru/admin) yang dapat memakai jalur ini. */
    private function cariOrangTua(string $identitas): ?User
    {
        $identitas = trim($identitas);
        if ($identitas === '') {
            return null;
        }

        $user = User::query()->where('username', $identitas)->first();

        return $user && $user->hasRole(Peran::OrangTua->value) && ! $user->hasAnyRole([Peran::SuperAdmin->value, Peran::AdminTu->value]) ? $user : null;
    }

    private function nomorTerverifikasi(User $user): ?string
    {
        $baris = OrangTua::query()->where('user_id', $user->id)->whereNotNull('no_wa')->whereNotNull('no_wa_terverifikasi_pada')->orderBy('id')->get();
        $pilih = $baris->first(fn (OrangTua $o) => $o->hubungan === Hubungan::Ibu) ?? $baris->first();

        return $pilih ? NomorWa::normalisasi($pilih->no_wa, $this->pengaturan->kodeNegara()) : null;
    }

    private function hash(string $kode): string
    {
        return hash_hmac('sha256', 'reset|'.$kode, (string) config('app.key'));
    }
}
