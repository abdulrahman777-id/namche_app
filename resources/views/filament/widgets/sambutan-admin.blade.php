@php
    $jam = (int) now()->format('G');
    $salam = match (true) { $jam < 11 => 'Selamat pagi', $jam < 15 => 'Selamat siang', $jam < 18 => 'Selamat sore', default => 'Selamat malam' };
    $warna = [
        'daun' => 'bg-daun-100 text-daun-800',
        'toska' => 'bg-toska-100 text-toska-900',
        'saga' => 'bg-saga-100 text-saga-800',
        'kunyit' => 'bg-kunyit-100 text-kunyit-800',
    ];
@endphp
<x-filament-widgets::widget>
    <div class="overflow-hidden rounded-3xl bg-white ring-1 ring-toska-100">
        <div class="kawung bg-toska-700 px-6 py-6 text-white sm:px-8">
            <p class="text-sm font-medium text-toska-100">
                {{ now()->translatedFormat('l, j F Y') }}@if ($tahunAjaran) &nbsp;&middot;&nbsp; Tahun ajaran {{ $tahunAjaran }}@endif
            </p>
            <p class="mt-3 text-lg font-semibold text-kunyit-200">{{ $salam }},</p>
            <h2 class="text-3xl font-extrabold leading-tight">{{ $nama }}</h2>
        </div>
        <dl class="grid grid-cols-2 gap-3 p-4 sm:grid-cols-4 sm:p-5">
            @foreach ($angka as $a)
                <div class="rounded-2xl px-4 py-3 {{ $warna[$a['warna']] }}">
                    <dt class="text-sm font-semibold">{{ $a['label'] }}</dt>
                    <dd class="text-3xl font-extrabold">{{ number_format($a['nilai'], 0, ',', '.') }}</dd>
                </div>
            @endforeach
        </dl>
    </div>
</x-filament-widgets::widget>
