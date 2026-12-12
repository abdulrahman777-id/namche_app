<?php

namespace App\Enums;

enum KondisiRuang: string
{
    case Baik = 'baik';
    case RusakRingan = 'rusak_ringan';
    case RusakBerat = 'rusak_berat';

    public function label(): string
    {
        return match ($this) {
            self::Baik => 'Baik',
            self::RusakRingan => 'Rusak ringan',
            self::RusakBerat => 'Rusak berat',
        };
    }

    /** @return array<string, string> nilai => label */
    public static function opsi(): array
    {
        $hasil = [];
        foreach (self::cases() as $k) {
            $hasil[$k->value] = $k->label();
        }

        return $hasil;
    }

    public static function cari(?string $teks): ?self
    {
        $kunci = preg_replace('/[^a-z0-9]+/', '', mb_strtolower((string) $teks)) ?? '';
        foreach (self::cases() as $k) {
            if ($kunci !== '' && ($kunci === preg_replace('/[^a-z0-9]+/', '', mb_strtolower($k->label())) || $kunci === preg_replace('/[^a-z0-9]+/', '', $k->value))) {
                return $k;
            }
        }

        return null;
    }
}
