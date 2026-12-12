<?php

namespace App\Services\Keamanan;

use App\Services\Fonnte\TemplatPesan;
use Illuminate\Validation\ValidationException;

/**
 * Penyaring teks bebas yang diketik pengguna (alasan izin, catatan, kemajuan kelas, pengumuman) terhadap spam:
 *  - tautan (alamat web, nama domain, tautan WhatsApp/Telegram): ditolak di semua kolom kecuali yang diizinkan
 *    (pengumuman oleh staf berhak);
 *  - frasa khas judi online dan iklan (mis. "slot gacor", "togel", "maxwin"), termasuk yang disamarkan dengan spasi,
 *    tanda baca, atau angka pengganti huruf: ditolak di semua kolom.
 * Frasa dipilih yang khas spam agar pelajaran tentang bahaya judi online tidak ikut terblokir. Pertahanan berlapis:
 * keluaran tetap di-escape dan pesan WhatsApp memakai {@see TemplatPesan}.
 */
final class PenyaringKonten
{
    public const PESAN_TAUTAN = 'Tautan (link) tidak diperbolehkan di kolom ini.';

    public const PESAN_KATA = 'Teks mengandung kata atau iklan yang tidak diperbolehkan.';

    /** Frasa spam (tanpa spasi dan tanda baca). */
    private const FRASA = [
        'slotgacor', 'situsslot', 'slotonline', 'slotdemo', 'slot88', 'rtpslot', 'daftarslot', 'bandarslot', 'agenslot', 'linkslot',
        'maxwin', 'togel', 'sbobet', 'agenjudi', 'bandarjudi', 'situsjudi', 'judislot', 'judibola', 'bandartogel', 'bandarbola',
        'pokeronline', 'dominoqq', 'pkvgames', 'bandarq', 'casinoonline', 'kasinoonline', 'bolatangkas', 'taruhanbola', 'sabungayam',
        'linkalternatif', 'bonusnewmember', 'bonusdeposit', 'depositpulsa', 'depositreceh', 'gacorhariini', 'wdcepat', 'jackpotmaxwin',
    ];

    private const TLD = 'com|net|org|xyz|top|cc|vip|bet|win|club|online|site|link|info|live|click|shop|store|fun|pro|asia|tv|ws|icu|bio|biz|id|me|io|co|app|my\.id|co\.id|web\.id|sch\.id';

    /** Kembalikan pesan galat bila teks tidak boleh; null bila lolos. */
    public static function periksa(?string $teks, bool $izinkanTautan = false): ?string
    {
        $teks = (string) $teks;
        if (trim($teks) === '') {
            return null;
        }

        if (! $izinkanTautan && self::adaTautan($teks)) {
            return self::PESAN_TAUTAN;
        }

        return self::adaFrasaSpam($teks) ? self::PESAN_KATA : null;
    }

    /**
     * @param  array<string, string|null>  $kolom  nama kolom => isi
     *
     * @throws ValidationException
     */
    public static function pastikan(array $kolom, bool $izinkanTautan = false): void
    {
        $galat = [];
        foreach ($kolom as $nama => $isi) {
            $pesan = self::periksa($isi, $izinkanTautan);
            if ($pesan !== null) {
                $galat[$nama] = $pesan;
            }
        }
        if ($galat !== []) {
            throw ValidationException::withMessages($galat);
        }
    }

    public static function adaTautan(string $teks): bool
    {
        $teks = self::tanpaKarakterSiluman($teks);

        return preg_match('~(?:https?|ftp)\s*:\s*/|(?:^|[^a-z0-9])www\s*\.|(?:^|[^a-z0-9])(?:wa\.me|t\.me|bit\.ly|tinyurl\.com|s\.id|linktr\.ee|shorturl\.at|cutt\.ly)\b|(?:^|[^a-z0-9@.-])[a-z0-9][a-z0-9-]{1,62}\s?(?:\.|\[\.\]|\(\.\)|\s+dot\s+)\s?(?:'.self::TLD.')(?![a-z0-9])~iu', $teks) === 1;
    }

    public static function adaFrasaSpam(string $teks): bool
    {
        $dasar = mb_strtolower(self::tanpaKarakterSiluman($teks));

        // Angka/lambang pengganti huruf (s10t g4c0r); angka 1 dapat berarti i atau l.
        $varian = [
            $dasar,
            strtr($dasar, ['0' => 'o', '1' => 'i', '3' => 'e', '4' => 'a', '5' => 's', '7' => 't', '8' => 'b', '@' => 'a', '$' => 's', '!' => 'i']),
            strtr($dasar, ['0' => 'o', '1' => 'l', '3' => 'e', '4' => 'a', '5' => 's', '7' => 't', '8' => 'b', '@' => 'a', '$' => 's', '!' => 'i']),
        ];

        foreach ($varian as $v) {
            $rapat = preg_replace('/[^a-z0-9]+/', '', $v) ?? '';
            foreach (self::FRASA as $frasa) {
                if (str_contains($rapat, $frasa)) {
                    return true;
                }
            }
        }

        return false;
    }

    /** Buang karakter lebar-nol dan kendali yang dipakai untuk menyamarkan kata. */
    private static function tanpaKarakterSiluman(string $teks): string
    {
        return preg_replace('/[\x{200B}-\x{200F}\x{2060}\x{FEFF}\x{00AD}]/u', '', $teks) ?? $teks;
    }
}
