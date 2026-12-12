<?php

namespace App\Filament\Widgets;

use App\Enums\Izin;
use App\Enums\StatusIzin;
use App\Enums\StatusNotifikasi;
use App\Filament\Pages\PasswordAwalHalaman;
use App\Filament\Pages\PengaturanFonnte;
use App\Filament\Resources\GuruMapels\GuruMapelResource;
use App\Filament\Resources\Gurus\GuruResource;
use App\Filament\Resources\NotifikasiWas\NotifikasiWaResource;
use App\Filament\Resources\PengajuanIzins\PengajuanIzinResource;
use App\Filament\Resources\WaliKelas\WaliKelasResource;
use App\Filament\Widgets\Concerns\DataKelasAktif;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\NotifikasiWa;
use App\Models\PasswordAwal;
use App\Models\PengajuanIzin;
use App\Models\PengajuanIzinJam;
use App\Models\TahunAjaran;
use App\Services\Fonnte\PemberitahuanWaGuru;
use App\Services\Supervisi\SupervisiSesi;
use Filament\Widgets\Widget;

/** Daftar hal yang perlu ditindak admin; yang sudah beres tampil di bawah dengan tanda centang. */
class PerluPerhatian extends Widget
{
    use DataKelasAktif;

    protected string $view = 'filament.widgets.perlu-perhatian';

    protected int|string|array $columnSpan = 1;

    /** Dimuat bersama halaman (kueri ringan) agar tidak ada kotak kosong saat pertama dibuka. */
    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        return (bool) (auth()->user()?->can(Izin::DashboardSekolah->value));
    }

    protected static ?int $sort = -8;

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $user = auth()->user();
        $kelasIds = $this->kelasAktifIds();
        $tahun = TahunAjaran::aktif();
        $item = [];

        $item[] = [
            'label' => 'Izin menunggu persetujuan',
            'jumlah' => PengajuanIzin::query()->where('status', StatusIzin::Diajukan->value)->count()
                + PengajuanIzinJam::query()->where('status', 'menunggu')->count(),
            'ikon' => 'heroicon-o-document-text', 'url' => PengajuanIzinResource::canAccess() ? PengajuanIzinResource::getUrl() : null,
        ];
        $item[] = [
            'label' => 'Jam kosong 7 hari terakhir (sesi belum diisi lengkap)',
            // Jam kosong sebenarnya: sesi berizin disetujui tidak dihitung.
            'jumlah' => app(SupervisiSesi::class)->hitung(now()->subDays(7)->startOfDay(), now()->subDay()->startOfDay(), null, null)['belum_diisi'],
            'ikon' => 'heroicon-o-clipboard-document-check', 'url' => null,
        ];
        $item[] = [
            'label' => 'Guru belum punya mata pelajaran',
            'jumlah' => Guru::query()->whereDoesntHave('mataPelajaran')->count(),
            'ikon' => 'heroicon-o-book-open', 'url' => GuruMapelResource::canAccess() ? GuruMapelResource::getUrl() : null,
        ];
        $item[] = [
            'label' => 'Kelas belum punya wali kelas',
            'jumlah' => $tahun ? Kelas::query()->where('tahun_ajaran_id', $tahun->id)->whereDoesntHave('waliKelas')->count() : 0,
            'ikon' => 'heroicon-o-identification', 'url' => WaliKelasResource::canAccess() ? WaliKelasResource::getUrl() : null,
        ];
        $wa = app(PemberitahuanWaGuru::class);
        $item[] = [
            'label' => 'Kepala Sekolah/Waka Kurikulum belum dapat menerima WhatsApp',
            'jumlah' => count($wa->kendalaPenerimaPimpinan()),
            'ikon' => 'heroicon-o-device-phone-mobile',
            'url' => PengaturanFonnte::canAccess() ? PengaturanFonnte::getUrl() : (GuruResource::canAccess() ? GuruResource::getUrl() : null),
        ];
        $item[] = [
            'label' => 'Guru mengajar belum punya nomor WhatsApp',
            'jumlah' => $wa->jumlahGuruMengajarTanpaNomor(),
            'ikon' => 'heroicon-o-phone-x-mark', 'url' => GuruResource::canAccess() ? GuruResource::getUrl() : null,
        ];
        if ($user?->can(Izin::KelolaAkun->value)) {
            $item[] = [
                'label' => 'Password awal menunggu dicetak',
                'jumlah' => PasswordAwal::query()->count(),
                'ikon' => 'heroicon-o-printer', 'url' => PasswordAwalHalaman::getUrl(),
            ];
        }
        if ($user?->can(Izin::PengaturanFonnte->value)) {
            $item[] = [
                'label' => 'Pesan WhatsApp gagal terkirim',
                'jumlah' => NotifikasiWa::query()->where('status', StatusNotifikasi::Gagal->value)->count(),
                'ikon' => 'heroicon-o-chat-bubble-left-right', 'url' => NotifikasiWaResource::getUrl(),
            ];
        }

        $perlu = array_values(array_filter($item, fn ($i) => $i['jumlah'] > 0));
        usort($perlu, fn ($a, $b) => $b['jumlah'] <=> $a['jumlah']);

        return ['perlu' => $perlu, 'beres' => array_values(array_filter($item, fn ($i) => $i['jumlah'] === 0))];
    }
}
