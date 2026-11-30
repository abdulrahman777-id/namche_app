<?php

namespace App\Enums;

use App\Imports\Dapodik\NamaKolom;

/** Hari menurut ISO-8601: 1 = Senin ... 7 = Minggu. */
enum Hari: int
{
    case Senin = 1;
    case Selasa = 2;
    case Rabu = 3;
    case Kamis = 4;
    case Jumat = 5;
    case Sabtu = 6;
    case Minggu = 7;

    public function label(): string
    {
        return $this->name;
    }

    /** @return array<int, string> */
    public static function opsi(): array
    {
        $hasil = [];
        foreach (self::cases() as $hari) {
            $hasil[$hari->value] = $hari->label();
        }

        return $hasil;
    }

    /** Terima "Senin", "senin", "SEN", "Jum'at", atau angka 1-7. */
    public static function dariTeks(?string $teks): ?self
    {
        $teks = NamaKolom::normal($teks);
        if ($teks === '') {
            return null;
        }

        if (ctype_digit($teks)) {
            return self::tryFrom((int) $teks);
        }

        $alias = [
            'senin' => self::Senin, 'sen' => self::Senin, 'mon' => self::Senin,
            'selasa' => self::Selasa, 'sel' => self::Selasa, 'tue' => self::Selasa,
            'rabu' => self::Rabu, 'rab' => self::Rabu, 'wed' => self::Rabu,
            'kamis' => self::Kamis, 'kam' => self::Kamis, 'thu' => self::Kamis,
            'jumat' => self::Jumat, 'jum at' => self::Jumat, 'jum' => self::Jumat, 'fri' => self::Jumat,
            'sabtu' => self::Sabtu, 'sab' => self::Sabtu, 'sat' => self::Sabtu,
            'minggu' => self::Minggu, 'min' => self::Minggu, 'ahad' => self::Minggu, 'sun' => self::Minggu,
        ];

        return $alias[$teks] ?? null;
    }
}
