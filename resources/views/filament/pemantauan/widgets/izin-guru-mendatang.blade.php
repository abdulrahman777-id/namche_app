<x-filament-widgets::widget>
    <div class="bayang-lembut h-full rounded-2xl bg-white p-5 ring-1 ring-slate-100">
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-kunyit-100 text-kunyit-700">
                    @svg('heroicon-o-document-check', 'size-6', ['aria-hidden' => 'true'])
                </span>
                <div>
                    <h3 class="text-base font-extrabold text-toska-950">Izin mengajar guru</h3>
                    <p class="text-sm text-slate-500">Guru berizin 7 hari ke depan</p>
                </div>
            </div>
            <a href="{{ $url }}" class="shrink-0 text-sm font-semibold text-toska-700 hover:underline">Buka</a>
        </div>

        @if ($penyetuju)
            <p class="mt-4 rounded-xl px-4 py-3 text-sm font-semibold {{ $menunggu > 0 ? 'bg-kunyit-50 text-kunyit-900' : 'bg-daun-50 text-daun-800' }}">
                {{ $menunggu > 0 ? $menunggu.' pengajuan menunggu keputusan Anda' : 'Tidak ada pengajuan yang menunggu' }}
            </p>
        @endif

        @if ($berizin->isEmpty())
            <p class="mt-4 text-sm text-slate-500">Tidak ada guru berizin dalam tujuh hari ke depan.</p>
        @else
            <ul class="mt-3 divide-y divide-slate-100">
                @foreach ($berizin as $i)
                    <li class="py-2 text-sm">
                        <span class="block font-semibold text-slate-800">{{ $i->guru->nama }}</span>
                        <span class="block text-slate-500">{{ $i->rentangTampil() }} &middot; {{ $i->jenis->label() }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-filament-widgets::widget>
