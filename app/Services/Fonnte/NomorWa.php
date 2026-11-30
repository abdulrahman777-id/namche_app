<?php

namespace App\Services\Fonnte;

/** Normalisasi nomor WhatsApp ke format internasional tanpa tanda plus, mis. 62812… (FR-16). */
class NomorWa
{
    /** @return string|null null bila bukan nomor ponsel yang masuk akal */
    public static function normalisasi(?string $nomor, string $kodeNegara = '62'): ?string
    {
        $nomor = trim((string) $nomor);
        if ($nomor === '') {
            return null;
        }

        // Hanya digit, spasi, strip, kurung, titik, dan plus di awal yang boleh muncul.
        if (preg_match('/^\+?[\d\s().-]+$/', $nomor) !== 1) {
            return null;
        }

        $digit = preg_replace('/\D+/', '', $nomor) ?? '';
        $kodeNegara = preg_replace('/\D+/', '', $kodeNegara) ?: '62';

        if (str_starts_with($digit, '00'.$kodeNegara)) {
            $digit = substr($digit, 2);
        } elseif (str_starts_with($digit, '0')) {
            $digit = $kodeNegara.substr($digit, 1);
        } elseif ($kodeNegara === '62' && str_starts_with($digit, '8')) {
            $digit = '62'.$digit;
        }

        if (! str_starts_with($digit, $kodeNegara)) {
            return null;
        }

        // Ponsel Indonesia: 62 8xx + 8–11 digit; negara lain: 8–15 digit total.
        $valid = $kodeNegara === '62'
            ? preg_match('/^628\d{8,11}$/', $digit) === 1
            : preg_match('/^\d{8,15}$/', $digit) === 1;

        return $valid ? $digit : null;
    }
}
