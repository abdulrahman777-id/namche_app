<?php

namespace App\Enums;

enum JenisRuang: string
{
    case RuangKelas = 'ruang_kelas';
    case Laboratorium = 'laboratorium';
    case Perpustakaan = 'perpustakaan';
    case Aula = 'aula';
    case RuangGuru = 'ruang_guru';
    case RuangKepalaSekolah = 'ruang_kepala_sekolah';
    case RuangTu = 'ruang_tu';
    case RuangBk = 'ruang_bk';
    case Uks = 'uks';
    case Mushola = 'mushola';
    case Pertemuan = 'pertemuan';
    case Lapangan = 'lapangan';
    case Gudang = 'gudang';
    case Lainnya = 'lainnya';

    public function label(): string
    {
        return match ($this) {
            self::RuangKelas => 'Ruang kelas',
            self::Laboratorium => 'Laboratorium',
            self::Perpustakaan => 'Perpustakaan',
            self::Aula => 'Aula',
            self::RuangGuru => 'Ruang guru',
            self::RuangKepalaSekolah => 'Ruang Kepala Sekolah',
            self::RuangTu => 'Ruang TU',
            self::RuangBk => 'Ruang BK',
            self::Uks => 'UKS',
            self::Mushola => 'Masjid/Mushola',
            self::Pertemuan => 'Ruang pertemuan',
            self::Lapangan => 'Lapangan/olahraga',
            self::Gudang => 'Gudang',
            self::Lainnya => 'Lainnya',
        };
    }

    /** @return array<string, string> nilai => label */
    public static function opsi(): array
    {
        $hasil = [];
        foreach (self::cases() as $j) {
            $hasil[$j->value] = $j->label();
        }

        return $hasil;
    }

    /** Cocokkan teks bebas (label atau nilai, tanpa peduli huruf besar/kecil dan tanda baca) ke jenis. */
    public static function cari(?string $teks): ?self
    {
        $kunci = self::normal($teks);
        if ($kunci === '') {
            return null;
        }
        foreach (self::cases() as $j) {
            if ($kunci === self::normal($j->label()) || $kunci === self::normal($j->value)) {
                return $j;
            }
        }

        return null;
    }

    private static function normal(?string $teks): string
    {
        return preg_replace('/[^a-z0-9]+/', '', mb_strtolower((string) $teks)) ?? '';
    }
}
