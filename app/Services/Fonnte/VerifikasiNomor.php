<?php

namespace App\Services\Fonnte;

use App\Actions\Audit\CatatAudit;
use App\Enums\Hubungan;
use App\Enums\KejadianWa;
use App\Enums\StatusNotifikasi;
use App\Jobs\KirimNotifikasiWaJob;
use App\Models\NotifikasiWa;
use App\Models\OrangTua;
use App\Models\User;
use App\Models\VerifikasiWa;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Verifikasi nomor WhatsApp orang tua dengan kode 6 digit yang dikirim lewat Fonnte (FR-16).
 * Kode disimpan sebagai hash HMAC, berlaku 10 menit, maksimal 5 kali salah, dan pengiriman dibatasi.
 */
class VerifikasiNomor
{
    public const BERLAKU_MENIT = 10;

    public const MAKS_SALAH = 5;

    public const JEDA_DETIK = 60;

    public const MAKS_KIRIM_PER_JAM = 5;

    public const MAKS_KODE_PER_NOMOR_PER_JAM = 6;

    public function __construct(private PengaturanFonnte $pengaturan, private AntreanWa $antrean, private CatatAudit $audit) {}

    /** Integrasi siap dan verifikasi diwajibkan: orang tua belum terverifikasi dialihkan ke halaman verifikasi. */
    public function wajibUntuk(User $user): bool
    {
        return $this->pengaturan->siapKirim()
            && $this->pengaturan->wajibVerifikasi()
            && $this->barisAkun($user)->isNotEmpty()
            && ! $this->terverifikasi($user);
    }

    public function terverifikasi(User $user): bool
    {
        return OrangTua::query()->where('user_id', $user->id)
            ->whereNotNull('no_wa')->whereNotNull('no_wa_terverifikasi_pada')->exists();
    }

    /** Nomor yang tersimpan pada akun (untuk mengisi formulir). */
    public function nomorSaatIni(User $user): ?string
    {
        return $this->barisUtama($user)?->no_wa;
    }

    /** @throws ValidationException */
    public function kirimKode(User $user, string $nomorMentah): void
    {
        if ($this->barisAkun($user)->isEmpty()) {
            throw ValidationException::withMessages(['nomor' => 'Akun ini belum terhubung dengan data orang tua.']);
        }

        $nomor = NomorWa::normalisasi($nomorMentah, $this->pengaturan->kodeNegara());
        if ($nomor === null) {
            throw ValidationException::withMessages(['nomor' => 'Nomor WhatsApp tidak valid. Contoh: 081234567890.']);
        }

        if (! $this->pengaturan->siapKirim()) {
            throw ValidationException::withMessages(['nomor' => 'Layanan WhatsApp sekolah belum aktif. Hubungi tata usaha untuk memverifikasi nomor Anda.']);
        }

        // Satu nomor (milik orang lain) tidak boleh dibanjiri kode dari banyak akun: batas per nomor tujuan.
        $kodeKeNomor = NotifikasiWa::query()->where('kejadian', KejadianWa::Verifikasi->value)
            ->where('target', $nomor)->where('created_at', '>', now()->subHour())->count();
        if ($kodeKeNomor >= self::MAKS_KODE_PER_NOMOR_PER_JAM) {
            throw ValidationException::withMessages(['nomor' => 'Nomor ini sudah menerima beberapa kode. Coba lagi satu jam lagi.']);
        }

        $terakhir = VerifikasiWa::query()->where('user_id', $user->id)->latest('id')->first();
        if ($terakhir && $terakhir->created_at && $terakhir->created_at->gt(now()->subSeconds(self::JEDA_DETIK))) {
            throw ValidationException::withMessages(['nomor' => 'Tunggu satu menit sebelum meminta kode baru.']);
        }

        $dalamSejam = VerifikasiWa::query()->where('user_id', $user->id)->where('created_at', '>', now()->subHour())->count();
        if ($dalamSejam >= self::MAKS_KIRIM_PER_JAM) {
            throw ValidationException::withMessages(['nomor' => 'Terlalu banyak permintaan kode. Coba lagi satu jam lagi.']);
        }

        $kode = (string) random_int(100000, 999999);

        DB::transaction(function () use ($user, $nomor, $kode) {
            VerifikasiWa::query()->where('user_id', $user->id)->where('kedaluwarsa_pada', '>', now())->update(['kedaluwarsa_pada' => now()]);
            VerifikasiWa::query()->create([
                'user_id' => $user->id, 'no_wa' => $nomor, 'kode_hash' => $this->hash($kode),
                'kedaluwarsa_pada' => now()->addMinutes(self::BERLAKU_MENIT),
            ]);

            $pesan = $this->antrean->antre(KejadianWa::Verifikasi, $nomor, ['kode' => $kode]);
            if ($pesan === null) {
                throw ValidationException::withMessages(['nomor' => 'Kode tidak dapat dikirim saat ini. Coba lagi nanti.']);
            }
        });

        KirimNotifikasiWaJob::dispatch();
    }

    /** @throws ValidationException */
    public function periksaKode(User $user, string $kodeMasukan): void
    {
        $kodeMasukan = preg_replace('/\D+/', '', $kodeMasukan) ?? '';

        $baris = VerifikasiWa::query()->where('user_id', $user->id)->latest('id')->first();
        if ($baris === null || $baris->kedaluwarsa_pada->isPast()) {
            throw ValidationException::withMessages(['kode' => 'Kode tidak berlaku atau sudah kedaluwarsa. Minta kode baru.']);
        }
        if ($baris->salah >= self::MAKS_SALAH) {
            throw ValidationException::withMessages(['kode' => 'Terlalu banyak kode salah. Minta kode baru.']);
        }

        if (! hash_equals($baris->kode_hash, $this->hash($kodeMasukan))) {
            $baris->increment('salah');
            throw ValidationException::withMessages(['kode' => 'Kode salah.']);
        }

        DB::transaction(function () use ($user, $baris) {
            $utama = $this->barisUtama($user);
            if ($utama !== null) {
                $utama->update(['no_wa' => $baris->no_wa, 'no_wa_terverifikasi_pada' => now()]);
            }
            VerifikasiWa::query()->where('user_id', $user->id)->delete();
            $this->audit->jalankan('wa.verifikasi', $utama, null, ['nomor' => $this->samarkan($baris->no_wa)], null, $user->id);
        });
    }

    /** Pesan kode yang sudah diantrekan tetapi belum terkirim, untuk info di halaman. */
    public function kodeMenunggu(User $user): bool
    {
        $baris = VerifikasiWa::query()->where('user_id', $user->id)->latest('id')->first();

        return $baris !== null && $baris->kedaluwarsa_pada->isFuture()
            && NotifikasiWa::query()->where('kejadian', KejadianWa::Verifikasi->value)
                ->where('target', $baris->no_wa)->where('status', StatusNotifikasi::Menunggu->value)->exists();
    }

    public function samarkan(string $nomor): string
    {
        return substr($nomor, 0, 4).str_repeat('•', max(0, strlen($nomor) - 7)).substr($nomor, -3);
    }

    /** @return Collection<int, OrangTua> */
    private function barisAkun(User $user): Collection
    {
        return OrangTua::query()->where('user_id', $user->id)->orderBy('id')->get();
    }

    /** Baris yang menyimpan nomor akun: ibu bila ada, selain itu baris pertama. */
    private function barisUtama(User $user): ?OrangTua
    {
        $baris = $this->barisAkun($user);

        return $baris->first(fn (OrangTua $o) => $o->hubungan === Hubungan::Ibu) ?? $baris->first();
    }

    private function hash(string $kode): string
    {
        return hash_hmac('sha256', $kode, (string) config('app.key'));
    }
}
