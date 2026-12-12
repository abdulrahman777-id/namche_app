<x-filament-panels::page>
    @php($daftar = $this->kelompok())

    <x-filament::section icon="heroicon-o-exclamation-triangle" icon-color="warning" heading="Daftar hanya dapat dibuka satu kali">
        <span role="status">
            Setelah dibuka, password dihapus dari sistem. Cetak lewat peramban (Ctrl+P) lalu simpan sebagai PDF
            di tempat yang aman, dan serahkan kepada pemilik akun.
        </span>
    </x-filament::section>

    @php($belum = $this->belumMasuk())
    @if ($belum !== [])
        <x-filament::section heading="Akun yang belum pernah masuk" icon="heroicon-o-key" :description="array_sum($belum).' akun belum pernah masuk dan belum punya daftar password yang menunggu dicetak'">
            <p>
                Bila daftar password sudah terlanjur dibuka dan tidak sempat disimpan, password aslinya tidak dapat ditampilkan lagi
                (sistem hanya menyimpan hash). Gunakan tombol <strong>Buat ulang password awal</strong> di kanan atas untuk membuat yang baru
                bagi akun yang belum pernah masuk.
            </p>
            <ul style="display:flex;flex-wrap:wrap;gap:.5rem 1.5rem;margin-top:.75rem">
                @foreach ($belum as $nama => $jumlah)
                    <li><strong>{{ $nama }}</strong> &middot; {{ $jumlah }} akun</li>
                @endforeach
            </ul>
        </x-filament::section>
    @endif

    <div wire:poll.10s>
        @if ($daftar->isEmpty())
            <x-filament::section>
                <p>Tidak ada password awal yang menunggu dicetak.</p>
                <p class="fi-section-header-description">
                    Password awal muncul di sini setelah akun dibuat atau password direset (data siswa, guru, atau akun staf).
                </p>
            </x-filament::section>
        @else
            <x-filament::section heading="Menunggu dicetak" :description="$daftar->sum('jumlah').' akun dalam '.$daftar->count().' kelompok'">
                <ul style="display:flex;flex-direction:column;gap:.75rem">
                    @foreach ($daftar as $k)
                        <li style="display:flex;align-items:center;justify-content:space-between;gap:1rem">
                            <span><strong>{{ $k->kelompok }}</strong> &middot; {{ $k->jumlah }} akun</span>
                            <x-filament::button tag="a" size="sm" icon="heroicon-o-printer" color="gray"
                                :href="route('password-awal.cetak', ['kelompok' => $k->kelompok])" target="_blank" rel="noopener">
                                Cetak kelompok ini
                            </x-filament::button>
                        </li>
                    @endforeach
                </ul>
                <div style="margin-top:1.25rem">
                    <x-filament::button tag="a" icon="heroicon-o-printer"
                        :href="route('password-awal.cetak')" target="_blank" rel="noopener">
                        Cetak semua kelompok
                    </x-filament::button>
                </div>
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
