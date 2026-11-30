<?php

namespace App\Services\Dashboard;

use App\Enums\Izin;
use App\Models\PenugasanBk;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\PenugasanService;

/**
 * Cakupan data dashboard menurut akun: seluruh sekolah (Super Admin, TU, Kepala Sekolah, Waka),
 * atau hanya kelas yang diampu sebagai wali kelas / ditugaskan sebagai Guru BK.
 */
class LingkupDashboard
{
    public function __construct(private PenugasanService $penugasan) {}

    /** @return array{semua: bool, kelasIds: list<int>}|null null bila akun tidak berhak */
    public function untuk(User $user): ?array
    {
        if ($user->can(Izin::DashboardSekolah->value)) {
            return ['semua' => true, 'kelasIds' => []];
        }

        $ids = $user->can(Izin::LihatPresensiTerbatas->value) ? $this->kelasPenugasan($user) : [];

        return $ids === [] ? null : ['semua' => false, 'kelasIds' => $ids];
    }

    /** @return list<int> kelas wali kelas dan BK pada tahun ajaran aktif */
    private function kelasPenugasan(User $user): array
    {
        $ids = $this->penugasan->kelasWaliIds($user)->all();

        $guruId = $this->penugasan->guruId($user);
        $ta = TahunAjaran::aktif();
        if ($guruId !== null && $ta) {
            $ids = array_merge($ids, PenugasanBk::query()->where('guru_id', $guruId)->where('tahun_ajaran_id', $ta->id)->pluck('kelas_id')->map(fn ($i) => (int) $i)->all());
        }

        return array_values(array_unique(array_map('intval', $ids)));
    }
}
