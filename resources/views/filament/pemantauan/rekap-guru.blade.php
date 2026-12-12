<x-filament-panels::page>
    @php
        $rekap = $this->rekap();
        $kosongTotal = $rekap->sum('jam_kosong');
    @endphp

    <div style="display:flex;flex-wrap:wrap;align-items:end;gap:1rem;justify-content:space-between">
        <div>
            <label for="bulan" class="fi-section-header-description" style="display:block;margin-bottom:.25rem">Bulan</label>
            <select id="bulan" wire:model.live="bulan" class="fi-input" style="min-width:12rem;border-radius:.5rem;padding:.5rem .75rem;border:1px solid #cbd5e1">
                @foreach ($this->opsiBulan() as $nilai => $label)
                    <option value="{{ $nilai }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <x-filament::button wire:click="unduh" icon="heroicon-o-arrow-down-tray" color="gray">Unduh Excel</x-filament::button>
    </div>

    <x-filament::section heading="Rekap per guru"
        description="Mengajar = presensi dan kemajuan kelas tersimpan. Jam kosong = sesi sudah lewat tanpa itu dan tanpa izin disetujui. Guru dengan jam kosong terbanyak di atas.">
        @if ($rekap->isEmpty())
            <p>Belum ada sesi yang lewat pada bulan ini.</p>
        @else
            <div style="overflow-x:auto">
                <table style="width:100%;border-collapse:collapse;font-size:.9rem">
                    <thead>
                        <tr style="text-align:left;border-bottom:2px solid #e2e8f0">
                            <th style="padding:.5rem">Guru</th>
                            <th style="padding:.5rem;text-align:right">Terjadwal</th>
                            <th style="padding:.5rem;text-align:right">Tepat waktu</th>
                            <th style="padding:.5rem;text-align:right">Terlambat</th>
                            <th style="padding:.5rem;text-align:right">Digantikan</th>
                            <th style="padding:.5rem;text-align:right">Izin disetujui</th>
                            <th style="padding:.5rem;text-align:right">Jam kosong</th>
                            <th style="padding:.5rem;text-align:right">Mengajar</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rekap as $r)
                            <tr style="border-bottom:1px solid #f1f5f9">
                                <td style="padding:.5rem;font-weight:600">{{ $r['nama'] }}</td>
                                <td style="padding:.5rem;text-align:right">{{ $r['terjadwal'] }}</td>
                                <td style="padding:.5rem;text-align:right">{{ $r['tepat_waktu'] }}</td>
                                <td style="padding:.5rem;text-align:right">{{ $r['terlambat'] }}</td>
                                <td style="padding:.5rem;text-align:right">{{ $r['pengganti'] }}</td>
                                <td style="padding:.5rem;text-align:right">{{ $r['izin'] }}</td>
                                <td style="padding:.5rem;text-align:right;font-weight:700;{{ $r['jam_kosong'] > 0 ? 'color:#b93a2c' : '' }}">{{ $r['jam_kosong'] }}</td>
                                <td style="padding:.5rem;text-align:right">{{ $r['persen'] }}%</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="fi-section-header-description" style="margin-top:.75rem">Total jam kosong bulan ini: {{ $kosongTotal }} sesi.</p>
        @endif
    </x-filament::section>
</x-filament-panels::page>
