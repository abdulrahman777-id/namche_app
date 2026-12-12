<x-filament-widgets::widget>
    <div class="bayang-lembut h-full rounded-2xl bg-white p-5 ring-1 ring-slate-100">
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-saga-100 text-saga-600">
                    @svg('heroicon-o-shield-check', 'size-6', ['aria-hidden' => 'true'])
                </span>
                <div>
                    <h3 class="text-base font-extrabold text-toska-950">Guru piket hari ini</h3>
                    <p class="text-sm text-slate-500">
                        {{ now()->locale('id')->translatedFormat('l, j F') }}@if ($sumber === 'pengganti') &middot; piket pengganti @endif
                    </p>
                </div>
            </div>
            @if ($urlAtur)
                <a href="{{ $urlAtur }}" class="shrink-0 text-sm font-semibold text-toska-700 hover:underline">Atur piket</a>
            @endif
        </div>

        @if (count($guru))
            <ul class="mt-4 flex flex-wrap gap-2">
                @foreach ($guru as $nama)
                    <li class="flex items-center gap-2 rounded-full bg-toska-50 py-1 pl-1 pr-3 text-sm font-semibold text-toska-900 ring-1 ring-toska-100">
                        <span class="flex size-7 items-center justify-center rounded-full bg-toska-700 text-xs font-extrabold text-white">{{ mb_strtoupper(mb_substr($nama, 0, 1)) }}</span>
                        {{ $nama }}
                    </li>
                @endforeach
            </ul>
        @else
            <p class="mt-4 rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-500">Belum ada guru piket untuk hari ini.</p>
        @endif
    </div>
</x-filament-widgets::widget>
