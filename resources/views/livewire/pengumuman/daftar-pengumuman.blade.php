<div class="space-y-4">

    <div class="flex items-center justify-between gap-3">
        <h1 class="flex items-center gap-3 text-2xl font-extrabold leading-tight text-brand-950"><span class="chip-ikon bg-saga-100 text-saga-600">@svg('heroicon-o-megaphone', 'size-6', ['aria-hidden' => 'true'])</span><span class="min-w-0">Pengumuman</span></h1>
        @if ($dapatMengelola)
            <a href="{{ route('pengumuman.kelola') }}" class="inline-flex h-11 items-center rounded-xl bg-brand-700 px-4 text-sm font-bold text-white hover:bg-brand-800">Tulis pengumuman</a>
        @endif
    </div>

    @forelse ($pengumuman as $p)
        <article class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-brand-100">
            <div class="flex items-start justify-between gap-3">
                <h2 class="text-lg font-bold leading-snug text-brand-950">{{ $p->judul }}</h2>
                <span class="shrink-0 rounded-full bg-saga-100 px-2.5 py-0.5 text-xs font-bold text-saga-800">{{ $p->labelSasaran() }}</span>
            </div>
            <p class="mt-1 text-xs font-medium text-brand-700">{{ $p->created_at->translatedFormat('d F Y, H:i') }}@if ($p->pembuat) · {{ $p->pembuat->name }}@endif</p>
            <p class="mt-3 whitespace-pre-line break-words text-sm text-slate-800">{{ $p->isi }}</p>
        </article>
    @empty
        <p class="rounded-2xl bg-white p-6 text-center text-sm text-slate-600 ring-1 ring-brand-100">Belum ada pengumuman untuk Anda.</p>
    @endforelse

    {{ $pengumuman->links() }}
</div>
