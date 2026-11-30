<?php

namespace App\Services\Fonnte;

/** Hasil satu panggilan ke API Fonnte. */
final class HasilKirim
{
    public const BERHASIL = 'berhasil';

    /** Gagal sementara (jaringan, server): dicoba ulang dan dihitung sebagai percobaan. */
    public const ULANG = 'ulang';

    /** Gagal permanen (nomor tidak valid): langsung ditandai gagal. */
    public const GAGAL = 'gagal';

    /** Masalah konfigurasi/perangkat (token salah, kuota habis, perangkat putus): ditahan tanpa menghabiskan percobaan. */
    public const TERTAHAN = 'tertahan';

    public function __construct(public readonly string $jenis, public readonly string $respons, public readonly ?string $alasan = null) {}

    public function berhasil(): bool
    {
        return $this->jenis === self::BERHASIL;
    }
}
