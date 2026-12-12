@php
    $jam = (int) now()->format('G');
    $salam = match (true) { $jam < 11 => 'Selamat pagi', $jam < 15 => 'Selamat siang', $jam < 18 => 'Selamat sore', default => 'Selamat malam' };
    $chip = [
        'daun' => 'bg-daun-100 text-daun-700',
        'toska' => 'bg-toska-100 text-toska-700',
        'saga' => 'bg-saga-100 text-saga-600',
        'kunyit' => 'bg-kunyit-100 text-kunyit-700',
    ];
@endphp
<x-filament-widgets::widget>
    <div class="space-y-4">
        <div class="latar-utama rounded-3xl px-6 py-7 text-white shadow-lg shadow-toska-900/20 sm:px-8">
            <p class="inline-flex items-center gap-2 rounded-full bg-white/15 px-3 py-1 text-sm font-semibold text-white ring-1 ring-white/20">
                @svg('heroicon-o-calendar-days', 'size-4', ['aria-hidden' => 'true'])
                {{ now()->locale('id')->translatedFormat('l, j F Y') }}@if ($tahunAjaran) &nbsp;&middot;&nbsp; Tahun ajaran {{ $tahunAjaran }}@endif
            </p>
            <p class="mt-4 text-lg font-semibold text-kunyit-200">{{ $salam }},</p>
            <h2 class="text-3xl font-extrabold leading-tight tracking-tight">{{ $nama }}</h2>
        </div>
        <dl class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach ($angka as $a)
                @php
                    $isi = '<span class="flex size-12 shrink-0 items-center justify-center rounded-xl '.$chip[$a['warna']].'">'
                        .svg($a['ikon'], 'size-6', ['aria-hidden' => 'true'])->toHtml().'</span>';
                @endphp
                @if ($a['url'])
                    <a href="{{ $a['url'] }}" class="bayang-lembut flex items-center gap-4 rounded-2xl bg-white p-4 ring-1 ring-slate-100 transition hover:-translate-y-0.5 hover:ring-toska-200">
                @else
                    <div class="bayang-lembut flex items-center gap-4 rounded-2xl bg-white p-4 ring-1 ring-slate-100">
                @endif
                    {!! $isi !!}
                    <div class="min-w-0">
                        <dt class="truncate text-sm font-semibold text-slate-500">{{ $a['label'] }}</dt>
                        <dd class="text-2xl font-extrabold text-toska-950">{{ number_format($a['nilai'], 0, ',', '.') }}</dd>
                    </div>
                @if ($a['url'])
                    </a>
                @else
                    </div>
                @endif
            @endforeach
        </dl>
    </div>
</x-filament-widgets::widget>
