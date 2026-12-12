<?php

namespace App\Filament\Pages;

use App\Actions\Audit\CatatAudit;
use App\Enums\Izin;
use App\Enums\StatusNotifikasi;
use App\Filament\Clusters\Whatsapp\WhatsappCluster;
use App\Models\NotifikasiWa;
use App\Services\Fonnte\KlienFonnte;
use App\Services\Fonnte\NomorWa;
use App\Services\Fonnte\PemberitahuanWaGuru;
use App\Services\Fonnte\PengaturanFonnte as Pengaturan;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/** Halaman pengaturan Fonnte khusus Super Admin (FR-17). Token tidak pernah ditampilkan kembali. */
class PengaturanFonnte extends Page implements HasSchemas
{
    use InteractsWithSchemas;

    protected string $view = 'filament.pages.pengaturan-fonnte';

    protected static ?string $title = 'Pengaturan Fonnte';

    protected static ?string $navigationLabel = 'Pengaturan Fonnte';

    protected static ?int $navigationSort = 1;

    protected static ?string $cluster = WhatsappCluster::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    /** @var array<string, mixed> */
    public array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->can(Izin::PengaturanFonnte->value) ?? false;
    }

    public function mount(Pengaturan $pengaturan): void
    {
        [$min, $maks] = $pengaturan->jeda();
        [$mulai, $selesai] = $pengaturan->jamKirim();

        $this->getSchema('form')?->fill([
            'aktif' => $pengaturan->aktif(),
            'wajib_verifikasi' => $pengaturan->wajibVerifikasi(),
            'kode_negara' => $pengaturan->kodeNegara(),
            'jeda_min' => $min,
            'jeda_maks' => $maks,
            'jam_mulai' => $mulai,
            'jam_selesai' => $selesai,
            'maks_percobaan' => $pengaturan->maksPercobaan(),
            'jam_pengingat' => $pengaturan->jamPengingat(),
            'jam_ringkasan' => $pengaturan->jamRingkasan(),
            'token' => null,
            'hapus_token' => false,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('Akun Fonnte')->schema([
                TextInput::make('token')->label('Token perangkat')->password()->autocomplete('off')->maxLength(200)
                    ->placeholder(fn () => app(Pengaturan::class)->tokenTersamar() ?? 'Belum diisi')
                    ->helperText(fn () => app(Pengaturan::class)->adaToken()
                        ? 'Token tersimpan terenkripsi ('.app(Pengaturan::class)->tokenTersamar().'). Isi hanya bila ingin menggantinya.'
                        : 'Salin token dari dasbor Fonnte. Disimpan terenkripsi dan tidak akan ditampilkan lagi.'),
                Toggle::make('hapus_token')->label('Hapus token tersimpan')->visible(fn () => app(Pengaturan::class)->adaToken()),
            ]),
            Section::make('Pengiriman')->columns(2)->schema([
                Toggle::make('aktif')->label('Kirim notifikasi WhatsApp')->helperText('Dimatikan: tidak ada pesan baru yang diantrekan.'),
                Toggle::make('wajib_verifikasi')->label('Wajibkan orang tua memverifikasi nomor')
                    ->helperText('Hanya berlaku saat token terisi dan pengiriman aktif.'),
                TextInput::make('kode_negara')->label('Kode negara bawaan')->required()->maxLength(4)->regex('/^\d{1,4}$/'),
                TextInput::make('maks_percobaan')->label('Maksimal percobaan kirim')->numeric()->integer()->minValue(1)->maxValue(10)->required(),
                TextInput::make('jeda_min')->label('Jeda minimal antar pesan (detik)')->numeric()->integer()->minValue(0)->maxValue(120)->required(),
                TextInput::make('jeda_maks')->label('Jeda maksimal antar pesan (detik)')->numeric()->integer()->minValue(0)->maxValue(300)->required()
                    ->gte('jeda_min'),
                TimePicker::make('jam_mulai')->label('Jam kirim mulai')->seconds(false)->native(false)->format('H:i')->displayFormat('H:i')->required(),
                TimePicker::make('jam_selesai')->label('Jam kirim selesai')->seconds(false)->native(false)->format('H:i')->displayFormat('H:i')->required()->after('jam_mulai'),
            ]),
            Section::make('Pengingat presensi guru')->columns(2)
                ->description('Dikirim setiap hari kerja pada jam ini (atau pada pemeriksaan pertama sesudahnya). Atur sesudah jam pelajaran terakhir selesai agar sesi hari itu ikut tercakup.')
                ->schema([
                    TimePicker::make('jam_pengingat')->label('Pengingat sesi belum terisi (ke guru)')->seconds(false)->native(false)->format('H:i')->displayFormat('H:i')->required(),
                    TimePicker::make('jam_ringkasan')->label('Ringkasan jam kosong (ke Kepala Sekolah dan Waka Kurikulum)')->seconds(false)->native(false)->format('H:i')->displayFormat('H:i')->required()->after('jam_pengingat'),
                ]),
        ]);
    }

    public function simpan(Pengaturan $pengaturan): void
    {
        $data = $this->getSchema('form')?->getState() ?? [];

        $pengaturan->simpan([
            'aktif' => (bool) $data['aktif'],
            'wajib_verifikasi' => (bool) $data['wajib_verifikasi'],
            'kode_negara' => (string) $data['kode_negara'],
            'jeda_min' => (int) $data['jeda_min'],
            'jeda_maks' => (int) $data['jeda_maks'],
            'jam_mulai' => substr((string) $data['jam_mulai'], 0, 5),
            'jam_selesai' => substr((string) $data['jam_selesai'], 0, 5),
            'maks_percobaan' => (int) $data['maks_percobaan'],
            'jam_pengingat' => substr((string) $data['jam_pengingat'], 0, 5),
            'jam_ringkasan' => substr((string) $data['jam_ringkasan'], 0, 5),
        ], $data['token'] ?? null, (bool) ($data['hapus_token'] ?? false));

        $this->getSchema('form')?->fill([...$data, 'token' => null, 'hapus_token' => false]);

        Notification::make()->success()->title('Pengaturan disimpan')->send();
    }

    /** @return array<int, Action> */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('cekStatus')->label('Cek status perangkat')->icon(Heroicon::OutlinedSignal)->color('gray')
                ->action(function (KlienFonnte $klien) {
                    $status = $klien->statusPerangkat();
                    $rincian = collect([
                        $status['perangkat'] ? 'Nomor: '.$status['perangkat'] : null,
                        $status['paket'] ? 'Paket: '.$status['paket'] : null,
                        $status['kuota'] !== null ? 'Kuota: '.$status['kuota'] : null,
                        $status['kedaluwarsa'] ? 'Berlaku sampai: '.$status['kedaluwarsa'] : null,
                    ])->filter()->join(' · ');

                    $notifikasi = Notification::make()->title($status['pesan'])->body($rincian ?: null);
                    ($status['ok'] && $status['terhubung'] ? $notifikasi->success() : $notifikasi->danger())->send();
                }),
            Action::make('pesanUji')->label('Kirim pesan uji')->icon(Heroicon::OutlinedPaperAirplane)->color('gray')
                ->modalHeading('Kirim pesan uji')->modalSubmitActionLabel('Kirim')
                ->schema([
                    TextInput::make('nomor')->label('Nomor WhatsApp tujuan')->tel()->required()->placeholder('081234567890')
                        ->rule(fn () => function (string $atribut, mixed $nilai, \Closure $gagal) {
                            if (NomorWa::normalisasi((string) $nilai, app(Pengaturan::class)->kodeNegara()) === null) {
                                $gagal('Nomor WhatsApp tidak valid.');
                            }
                        }),
                ])
                ->action(function (array $data, KlienFonnte $klien, Pengaturan $pengaturan, CatatAudit $audit) {
                    $nomor = (string) NomorWa::normalisasi((string) $data['nomor'], $pengaturan->kodeNegara());
                    $hasil = $klien->kirim($nomor, "SMAN 6 Yogyakarta\nPesan uji dari aplikasi sekolah. Jika Anda menerima pesan ini, integrasi WhatsApp berfungsi.");
                    $audit->jalankan('wa.pesan_uji', null, null, ['tujuan' => substr($nomor, 0, 4).'••••'.substr($nomor, -3), 'hasil' => $hasil->jenis]);

                    $notifikasi = Notification::make();
                    if ($hasil->berhasil()) {
                        $notifikasi->success()->title('Pesan uji diterima Fonnte')->body('Periksa WhatsApp di nomor tujuan.')->send();
                    } else {
                        $notifikasi->danger()->title('Pesan uji gagal')->body($hasil->alasan ?? 'Tidak ada keterangan dari Fonnte.')->send();
                    }
                }),
        ];
    }

    /** Ringkasan antrean dan peringatan untuk bagian atas halaman. @return array<string, mixed> */
    public function ringkasan(): array
    {
        $pengaturan = app(Pengaturan::class);
        $hitung = NotifikasiWa::query()->selectRaw('status, count(*) as jumlah')->groupBy('status')->pluck('jumlah', 'status');

        $peringatan = [];
        if (! $pengaturan->adaToken()) {
            $peringatan[] = 'Token Fonnte belum diisi: pesan tidak dikirim dan tetap menunggu di antrean. Aplikasi lain berjalan normal.';
        }
        if (! $pengaturan->aktif()) {
            $peringatan[] = 'Pengiriman dinonaktifkan: tidak ada pesan baru yang diantrekan.';
        }
        if ($pengaturan->siapKirim() && ! $pengaturan->dalamJamKirim()) {
            $peringatan[] = 'Saat ini di luar jam kirim; pesan (kecuali kode verifikasi) menunggu sampai jam kirim.';
        }

        foreach (app(PemberitahuanWaGuru::class)->kendalaPenerimaPimpinan() as $kendala) {
            $peringatan[] = $kendala.' Pesan izin guru dan ringkasan jam kosong tidak sampai ke mereka.';
        }

        return [
            'peringatan' => $peringatan,
            'menunggu' => (int) ($hitung[StatusNotifikasi::Menunggu->value] ?? 0) + (int) ($hitung[StatusNotifikasi::Mengirim->value] ?? 0),
            'terkirim' => (int) ($hitung[StatusNotifikasi::Terkirim->value] ?? 0),
            'gagal' => (int) ($hitung[StatusNotifikasi::Gagal->value] ?? 0),
        ];
    }
}
