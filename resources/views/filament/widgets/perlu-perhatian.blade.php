<x-filament-widgets::widget>
    <div class="bayang-lembut h-full rounded-2xl bg-white p-5 ring-1 ring-slate-100">
        <div class="flex items-center gap-3">
            <span class="flex size-11 shrink-0 items-center justify-center rounded-xl {{ count($perlu) ? 'bg-kunyit-100 text-kunyit-700' : 'bg-daun-100 text-daun-700' }}">
                @svg(count($perlu) ? 'heroicon-o-bell-alert' : 'heroicon-o-check-badge', 'size-6', ['aria-hidden' => 'true'])
            </span>
            <div>
                <h3 class="text-base font-extrabold text-toska-950">Perlu perhatian</h3>
                <p class="text-sm text-slate-500">{{ count($perlu) ? count($perlu).' hal perlu ditindaklanjuti' : 'Semua beres, tidak ada yang menunggu' }}</p>
            </div>
        </div>

        @if (count($perlu))
            <ul class="mt-4 divide-y divide-slate-100">
                @foreach ($perlu as $i)
                    <li>
                        @if ($i['url'])
                            <a href="{{ $i['url'] }}" class="-mx-2 flex items-center gap-3 rounded-xl px-2 py-3 hover:bg-toska-50">
                        @else
                            <div class="-mx-2 flex items-center gap-3 px-2 py-3">
                        @endif
                            @svg($i['ikon'], 'size-5 shrink-0 text-slate-400', ['aria-hidden' => 'true'])
                            <span class="min-w-0 flex-1 text-sm font-semibold text-slate-700">{{ $i['label'] }}</span>
                            <span class="rounded-full bg-saga-600 px-2.5 py-0.5 text-xs font-extrabold text-white">{{ number_format($i['jumlah'], 0, ',', '.') }}</span>
                            @if ($i['url'])
                                @svg('heroicon-m-chevron-right', 'size-4 shrink-0 text-slate-400', ['aria-hidden' => 'true'])
                            @endif
                        @if ($i['url'])
                            </a>
                        @else
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif

        @if (count($beres))
            <ul class="mt-3 space-y-2 border-t border-slate-100 pt-3">
                @foreach ($beres as $i)
                    <li class="flex items-center gap-2 text-sm text-slate-500">
                        @svg('heroicon-s-check-circle', 'size-5 shrink-0 text-daun-600', ['aria-hidden' => 'true'])
                        <span>{{ $i['label'] }}: <span class="font-semibold text-daun-700">beres</span></span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-filament-widgets::widget>
