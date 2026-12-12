<?php

namespace App\Enums;

/**
 * Daftar permission sesuai matriks PRD Bagian 6.
 * Permission menjawab "boleh melakukan hal ini"; Policy menjawab
 * "boleh atas data yang ini" (kelas, sesi, anak, bidang waka).
 */
enum Izin: string
{
    case KelolaAkun = 'kelola-akun';
    case KelolaDataInduk = 'kelola-data-induk'; // termasuk impor Dapodik
    case KelolaJadwalPiket = 'kelola-jadwal-piket';
    case LihatDataIndukSemua = 'lihat-data-induk-semua';
    case IsiPresensiJurnal = 'isi-presensi-jurnal'; // sesi yang diajar
    case KoreksiPresensi = 'koreksi-presensi'; // SA semua; wali kelas hanya kelasnya
    case LihatPresensiSemua = 'lihat-presensi-semua';
    case LihatPresensiTerbatas = 'lihat-presensi-terbatas'; // kelas / sesi / diri / anak
    case LihatJurnalSemua = 'lihat-jurnal-semua'; // waka: hanya bidang Kurikulum
    case LihatJurnalKelas = 'lihat-jurnal-kelas';
    case AjukanIzinHarian = 'ajukan-izin-harian';
    case AjukanIzinPerJam = 'ajukan-izin-per-jam';
    case SetujuiIzinHarian = 'setujui-izin-harian'; // kelas
    case SetujuiDispensasi = 'setujui-dispensasi'; // waka: hanya bidang Kesiswaan
    case SetujuiIzinPerJam = 'setujui-izin-per-jam'; // guru: sesi; piket: tanggal piket
    case LihatCatatanBk = 'lihat-catatan-bk';
    case KelolaCatatanBk = 'kelola-catatan-bk'; // kelas penugasan
    case PengaturanFonnte = 'pengaturan-fonnte';
    case DashboardSekolah = 'dashboard-sekolah';
    case LihatAuditLog = 'lihat-audit-log';
    case TugaskanGuruPengganti = 'tugaskan-guru-pengganti'; // TU/SA; waka hanya bidang Kurikulum
    case KelolaPengumuman = 'kelola-pengumuman'; // TU/SA; waka
    case AksesPanelAdmin = 'akses-panel-admin';
    case AksesPanelPemantauan = 'akses-panel-pemantauan'; // panel desktop pemantauan (Kepala Sekolah, Waka)
    case AjukanIzinMengajar = 'ajukan-izin-mengajar'; // guru mengajukan izin tidak mengajar
    case SetujuiIzinMengajar = 'setujui-izin-mengajar'; // Kepala Sekolah (Waka Kurikulum bila didelegasikan)
    case KelolaModul = 'kelola-modul'; // saklar modul dan penugasan modul per akun (Super Admin)
}
