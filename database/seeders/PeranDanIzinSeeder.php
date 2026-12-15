<?php

namespace Database\Seeders;

use App\Enums\Izin;
use App\Enums\Peran;
use App\Models\BidangWaka;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Role dan permission sesuai matriks PRD Bagian 6. Idempotent.
 */
class PeranDanIzinSeeder extends Seeder
{
    /**
     * @return array<string, list<Izin>>
     */
    public static function matriks(): array
    {
        return [
            Peran::SuperAdmin->value => [
                Izin::KelolaAkun, Izin::KelolaDataInduk, Izin::KelolaJadwalPiket,
                Izin::LihatDataIndukSemua, Izin::KoreksiPresensi, Izin::LihatPresensiSemua,
                Izin::LihatJurnalSemua, Izin::PengaturanFonnte, Izin::DashboardSekolah, Izin::AksesPanelPemantauan,
                Izin::LihatAuditLog, Izin::TugaskanGuruPengganti, Izin::KelolaPengumuman, Izin::AksesPanelAdmin,
                Izin::KelolaModul,
            ],
            Peran::AdminTu->value => [
                Izin::KelolaAkun, Izin::KelolaDataInduk, Izin::KelolaJadwalPiket,
                Izin::LihatDataIndukSemua, Izin::LihatPresensiSemua, Izin::DashboardSekolah,
                Izin::TugaskanGuruPengganti, Izin::KelolaPengumuman, Izin::AksesPanelAdmin,
            ],
            Peran::KepalaSekolah->value => [
                Izin::LihatDataIndukSemua, Izin::LihatPresensiSemua, Izin::LihatJurnalSemua,
                Izin::LihatCatatanBk, Izin::DashboardSekolah, Izin::LihatAuditLog,
                Izin::AksesPanelPemantauan, Izin::SetujuiIzinMengajar,
            ],
            // Waka: Policy memeriksa bidang (Kurikulum untuk jurnal, Kesiswaan untuk dispensasi).
            Peran::Waka->value => [
                Izin::LihatDataIndukSemua, Izin::LihatPresensiSemua, Izin::LihatJurnalSemua,
                Izin::SetujuiDispensasi, Izin::TugaskanGuruPengganti, Izin::KelolaPengumuman, Izin::DashboardSekolah,
                Izin::AksesPanelPemantauan, Izin::AjukanIzinMengajar,
            ],
            Peran::WaliKelas->value => [
                Izin::KoreksiPresensi, Izin::LihatPresensiTerbatas, Izin::LihatJurnalKelas,
                Izin::SetujuiIzinHarian, Izin::AjukanIzinMengajar,
            ],
            Peran::Guru->value => [
                Izin::IsiPresensiJurnal, Izin::LihatPresensiTerbatas, Izin::SetujuiIzinPerJam, Izin::AjukanIzinMengajar,
            ],
            Peran::GuruPiket->value => [
                Izin::SetujuiIzinPerJam,
            ],
            Peran::GuruBk->value => [
                Izin::LihatPresensiTerbatas, Izin::KelolaCatatanBk, Izin::AjukanIzinMengajar,
            ],
            Peran::Siswa->value => [
                Izin::LihatPresensiTerbatas, Izin::AjukanIzinPerJam,
            ],
            Peran::OrangTua->value => [
                Izin::LihatPresensiTerbatas, Izin::AjukanIzinHarian,
            ],
        ];
    }

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (Izin::cases() as $izin) {
            Permission::findOrCreate($izin->value, 'web');
        }

        foreach (self::matriks() as $namaRole => $daftarIzin) {
            $role = Role::findOrCreate($namaRole, 'web');
            $role->syncPermissions(array_map(fn (Izin $i) => $i->value, $daftarIzin));
        }

        // Bidang Waka berbasis data; bidang lain dapat ditambah belakangan.
        foreach (['Kurikulum', 'Kesiswaan', 'Sarpras', 'Humas'] as $nama) {
            BidangWaka::query()->firstOrCreate(['nama' => $nama]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
