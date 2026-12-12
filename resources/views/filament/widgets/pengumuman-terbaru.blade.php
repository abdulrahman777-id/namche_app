<x-filament-widgets::widget>
    <div class="bayang-lembut h-full rounded-2xl bg-white p-5 ring-1 ring-slate-100">
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-saga-100 text-saga-600">
                    @svg('heroicon-o-megaphone', 'size-6', ['aria-hidden' => 'true'])
                </span>
                <div>
                    <h3 class="text-base font-extrabold text-toska-950">Pengumuman terbaru</h3>
                    <p class="text-sm text-slate-500">Kabar yang baru dikirim ke siswa dan orang tua</p>
                </div>
            </div>
            @if ($urlKelola)
                <a href="{{ $urlKelola }}" class="shrink-0 text-sm font-semibold text-toska-700 hover:underline">Kelola</a>
            @endif
        </div>

        @if ($daftar->isEmpty())
            <p class="mt-4 rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-500">Belum ada pengumuman.</p>
        @else
            <ul class="mt-3 divide-y divide-slate-100">
                @foreach ($daftar as $p)
                    <li class="py-3">
                        <p class="text-sm font-bold text-toska-950">{{ $p->judul }}</p>
                        <p class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-slate-500">
                            <span class="rounded-full bg-saga-100 px-2 py-0.5 font-semibold text-saga-600">{{ $p->sasaran->label() }}</span>
                            @if ($p->kirim_wa)<span class="rounded-full bg-daun-100 px-2 py-0.5 font-semibold text-daun-700">WhatsApp</span>@endif
                            <span>{{ $p->created_at->locale('id')->diffForHumans() }}</span>
                        </p>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-filament-widgets::widget>
