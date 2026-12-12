<?php

namespace App\Actions\Izin;

use App\Actions\Audit\CatatAudit;
use App\Enums\Izin;
use App\Enums\JenisIzin;
use App\Enums\StatusIzin;
use App\Models\HariLibur;
use App\Models\JadwalPelajaran;
use App\Models\JamPelajaran;
use App\Models\PengajuanIzin;
use App\Models\PengajuanIzinJam;
use App\Models\SesiPembelajaran;
use App\Models\Siswa;
use App\Models\User;
use App\Services\Fonnte\PemberitahuanWa;
use App\Services\Izin\KelasSiswa;
use App\Services\Keamanan\PenyaringKonten;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Siswa mengajukan izin tidak mengikuti pelajaran pada satu atau beberapa jam di satu tanggal (FR-14). */
class AjukanIzinPerJam
{
    public const MAKS_HARI_KE_DEPAN = 7;

    public function __construct(private KelasSiswa $kelasSiswa, private CatatAudit $audit, private PemberitahuanWa $wa) {}

    /**
     * @param  list<int>  $jadwalIds  jadwal_pelajaran yang dipilih (dari jadwal kelas siswa pada tanggal itu)
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function jalankan(User $pengguna, Siswa $siswa, CarbonInterface|string $tanggal, array $jadwalIds, string $alasan): PengajuanIzin
    {
        if (! $pengguna->can(Izin::AjukanIzinPerJam->value) || (int) $siswa->user_id !== $pengguna->id) {
            throw new AuthorizationException('Anda tidak berhak mengajukan izin untuk siswa ini.');
        }

        $tanggal = Carbon::parse($tanggal)->startOfDay();
        $hariIni = now()->startOfDay();
        $alasan = trim($alasan);

        if ($alasan === '') {
            throw ValidationException::withMessages(['alasan' => 'Alasan wajib diisi.']);
        }
        if (mb_strlen($alasan) > 1000) {
            throw ValidationException::withMessages(['alasan' => 'Alasan maksimal 1000 karakter.']);
        }
        PenyaringKonten::pastikan(['alasan' => $alasan]);
        if ($tanggal->lt($hariIni) || $tanggal->gt($hariIni->copy()->addDays(self::MAKS_HARI_KE_DEPAN))) {
            throw ValidationException::withMessages(['tanggal' => 'Tanggal harus hari ini sampai '.self::MAKS_HARI_KE_DEPAN.' hari ke depan.']);
        }
        if (HariLibur::query()->whereDate('tanggal', $tanggal->toDateString())->exists()) {
            throw ValidationException::withMessages(['tanggal' => 'Tanggal tersebut hari libur.']);
        }

        $jadwalIds = array_values(array_unique(array_map('intval', $jadwalIds)));
        if ($jadwalIds === []) {
            throw ValidationException::withMessages(['jadwal' => 'Pilih minimal satu jam pelajaran.']);
        }

        $kelasId = $this->kelasSiswa->kelasAktifId($siswa);
        $jadwal = JadwalPelajaran::query()->with('jamPelajaran')
            ->whereIn('id', $jadwalIds)->where('kelas_id', $kelasId)->where('hari', $tanggal->dayOfWeekIso)->get();

        if ($kelasId === null || $jadwal->count() !== count($jadwalIds)
            || $jadwal->contains(fn (JadwalPelajaran $j) => $j->jamPelajaran->jenis !== JamPelajaran::PELAJARAN)) {
            throw ValidationException::withMessages(['jadwal' => 'Jam yang dipilih tidak ada pada jadwal kelas Anda di tanggal tersebut.']);
        }

        $sudah = PengajuanIzinJam::query()
            ->whereIn('jadwal_pelajaran_id', $jadwalIds)
            ->whereHas('pengajuan', fn ($q) => $q->where('siswa_id', $siswa->id)->whereDate('tanggal_mulai', $tanggal->toDateString())
                ->whereIn('status', [StatusIzin::Diajukan->value, StatusIzin::Disetujui->value]))
            ->where('status', '!=', PengajuanIzinJam::DITOLAK)
            ->exists();
        if ($sudah) {
            throw ValidationException::withMessages(['jadwal' => 'Salah satu jam sudah pernah diajukan.']);
        }

        $izin = DB::transaction(function () use ($pengguna, $siswa, $tanggal, $jadwal, $alasan) {
            $izin = PengajuanIzin::query()->create([
                'siswa_id' => $siswa->id,
                'jenis' => JenisIzin::PerJam,
                'tanggal_mulai' => $tanggal->toDateString(),
                'tanggal_selesai' => $tanggal->toDateString(),
                'alasan' => $alasan,
                'status' => StatusIzin::Diajukan,
                'diajukan_oleh' => $pengguna->id,
            ]);

            $sesi = SesiPembelajaran::query()->whereDate('tanggal', $tanggal->toDateString())
                ->whereIn('jadwal_pelajaran_id', $jadwal->pluck('id'))->get()->keyBy('jadwal_pelajaran_id');

            foreach ($jadwal as $j) {
                $s = $sesi->get($j->id);
                PengajuanIzinJam::query()->create([
                    'pengajuan_izin_id' => $izin->id,
                    'jadwal_pelajaran_id' => $j->id,
                    'sesi_id' => $s?->id,
                    'jam_pelajaran_id' => $j->jam_pelajaran_id,
                    // Guru yang sebenarnya mengajar (bisa pengganti) bila sesi sudah terbentuk.
                    'guru_pengajar_id' => $s->guru_id_aktual ?? $j->guru_id,
                    'status' => PengajuanIzinJam::MENUNGGU,
                ]);
            }

            $this->audit->jalankan('izin.ajukan', $izin, null, [
                'jenis' => 'per_jam', 'tanggal' => $tanggal->toDateString(), 'jam' => $jadwal->pluck('jamPelajaran.urutan')->sort()->values()->all(),
            ], userId: $pengguna->id);

            return $izin;
        });

        $this->wa->izinBaru($izin);

        return $izin;
    }
}
