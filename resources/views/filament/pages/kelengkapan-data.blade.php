<x-filament-panels::page>
    @php($lap = $this->laporan())
    @php($r = $lap['ringkasan'])
    @php($kelompok = collect($lap['hasil'])->groupBy('kelompok'))

    <x-filament::section heading="Ringkasan" description="Pemeriksaan hanya membaca data; tidak ada yang diubah. Muat ulang halaman untuk memeriksa lagi setelah memperbaiki data.">
        <ul style="display:flex;flex-wrap:wrap;gap:.5rem 2rem">
            <li><x-filament::badge color="danger">{{ $r['perlu'] }}</x-filament::badge> perlu diperbaiki</li>
            <li><x-filament::badge color="warning">{{ $r['saran'] }}</x-filament::badge> saran melengkapi</li>
            <li><x-filament::badge color="success">{{ $r['baik'] }}</x-filament::badge> sudah baik</li>
        </ul>
    </x-filament::section>

    @foreach ($kelompok as $nama => $daftar)
        <x-filament::section :heading="$nama" collapsible>
            <ul style="display:flex;flex-direction:column;gap:1rem">
                @foreach ($daftar as $h)
                    <li>
                        <div style="display:flex;align-items:center;gap:.75rem;flex-wrap:wrap">
                            @if ($h['jumlah'] === 0)
                                <x-filament::badge color="success">Baik</x-filament::badge>
                            @elseif ($h['tingkat'] === 'perlu')
                                <x-filament::badge color="danger">Perlu</x-filament::badge>
                            @else
                                <x-filament::badge color="warning">Saran</x-filament::badge>
                            @endif
                            @if ($h['jumlah'] === 0)
                                <span>Tidak ada temuan: {{ $h['judul'] }}</span>
                            @else
                                <strong>{{ $h['judul'] }}</strong>
                            @endif
                            @if ($h['jumlah'] > 0)
                                <span>&middot; {{ $h['jumlah'] }}</span>
                            @endif
                        </div>
                        @if ($h['jumlah'] > 0)
                            @if ($h['contoh'] !== [])
                                <p style="margin-top:.25rem">{{ implode(', ', $h['contoh']) }}{{ $h['jumlah'] > count($h['contoh']) ? ', …' : '' }}</p>
                            @endif
                            <p class="fi-section-header-description" style="margin-top:.25rem">{{ $h['saran'] }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        </x-filament::section>
    @endforeach
</x-filament-panels::page>
