<?php

namespace App\Enums;

/** Kejadian yang memicu notifikasi WhatsApp (FR-15). */
enum KejadianWa: string
{
    case Alpa = 'alpa';
    case IzinHarianDisetujui = 'izin_harian_disetujui';
    case IzinHarianDitolak = 'izin_harian_ditolak';
    case IzinJamDisetujui = 'izin_jam_disetujui';
    case IzinJamDitolak = 'izin_jam_ditolak';
    case IzinBaru = 'izin_baru';
    case Pengumuman = 'pengumuman';
    case Verifikasi = 'verifikasi';
    case ResetPassword = 'reset_password';

    public function label(): string
    {
        return match ($this) {
            self::Alpa => 'Siswa alpa (ke orang tua)',
            self::IzinHarianDisetujui => 'Izin harian disetujui (ke orang tua)',
            self::IzinHarianDitolak => 'Izin harian ditolak (ke orang tua)',
            self::IzinJamDisetujui => 'Izin per jam disetujui (ke orang tua)',
            self::IzinJamDitolak => 'Izin per jam ditolak (ke orang tua)',
            self::IzinBaru => 'Pengajuan izin baru (ke penyetuju)',
            self::Pengumuman => 'Pengumuman penting',
            self::Verifikasi => 'Kode verifikasi nomor WhatsApp',
            self::ResetPassword => 'Kode reset password',
        };
    }

    /** Kode verifikasi tidak dapat dimatikan dan dikirim segera, di luar jam kirim. */
    public function dapatDinonaktifkan(): bool
    {
        return ! $this->mendesak();
    }

    /** Pesan berkode: dikirim segera di luar jam kirim, tanpa jeda, dan didahulukan. */
    public function mendesak(): bool
    {
        return in_array($this, [self::Verifikasi, self::ResetPassword], true);
    }

    public function templatBawaan(): string
    {
        return match ($this) {
            self::Alpa => "SMAN 6 Yogyakarta\nYth. Orang tua/wali {nama_siswa} ({kelas}). Ananda tercatat ALPA pada {tanggal}, jam ke-{jam} ({mapel}). Mohon konfirmasi ke wali kelas bila ada kekeliruan.",
            self::IzinHarianDisetujui => "SMAN 6 Yogyakarta\nPengajuan {jenis} untuk {nama_siswa} ({kelas}) pada {tanggal} telah DISETUJUI.",
            self::IzinHarianDitolak => "SMAN 6 Yogyakarta\nPengajuan {jenis} untuk {nama_siswa} ({kelas}) pada {tanggal} DITOLAK. Alasan: {alasan}",
            self::IzinJamDisetujui => "SMAN 6 Yogyakarta\nIzin tidak mengikuti pelajaran {nama_siswa} ({kelas}) pada {tanggal}, jam ke-{jam} ({mapel}) telah DISETUJUI.",
            self::IzinJamDitolak => "SMAN 6 Yogyakarta\nIzin tidak mengikuti pelajaran {nama_siswa} ({kelas}) pada {tanggal}, jam ke-{jam} ({mapel}) DITOLAK. Alasan: {alasan}",
            self::IzinBaru => "SMAN 6 Yogyakarta\nAda pengajuan {jenis} baru dari {nama_siswa} ({kelas}) untuk {tanggal} menunggu persetujuan Anda. Alasan: {alasan}. Buka aplikasi sekolah untuk memutuskan.",
            self::Pengumuman => "SMAN 6 Yogyakarta\nPENGUMUMAN: {judul}\n{isi}",
            self::Verifikasi => "SMAN 6 Yogyakarta\nKode verifikasi nomor WhatsApp Anda: {kode}. Berlaku 10 menit. Jangan bagikan kode ini kepada siapa pun.",
            self::ResetPassword => "SMAN 6 Yogyakarta\nKode reset password akun Anda: {kode}. Berlaku 10 menit. Jika Anda tidak memintanya, abaikan pesan ini dan jangan bagikan kode kepada siapa pun.",
        };
    }

    /** Placeholder yang dikenali templat. @return list<string> */
    public static function placeholder(): array
    {
        return ['nama_siswa', 'kelas', 'tanggal', 'jam', 'mapel', 'status', 'alasan', 'jenis', 'kode', 'judul', 'isi'];
    }

    /** Contoh data untuk pratinjau templat. @return array<string, string> */
    public static function dataContoh(): array
    {
        return [
            'nama_siswa' => 'Ani Contoh', 'kelas' => 'X E-1', 'tanggal' => '05-01-2027', 'jam' => '2',
            'mapel' => 'Matematika', 'status' => 'alpa', 'alasan' => 'Contoh alasan', 'jenis' => 'izin sakit', 'kode' => '123456', 'judul' => 'Libur Hari Raya', 'isi' => 'Pembelajaran diliburkan pada 10 Maret.',
        ];
    }
}
