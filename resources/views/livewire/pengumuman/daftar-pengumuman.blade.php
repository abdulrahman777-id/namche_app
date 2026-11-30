<div class="space-y-4">
    <a href="{{ route('beranda') }}" class="inline-flex min-h-11 items-center text-brand-800">← Beranda</a>

    <div class="flex items-center justify-between gap-3">
        <h1 class="text-xl font-semibold">Pengumuman</h1>
        @if ($dapatMengelola)
            <a href="{{ route('pengumuman.kelola') }}" class="inline-flex h-11 items-center rounded-lg bg-brand-700 px-4 text-sm font-medium text-white hover:bg-brand-800">Tulis pengumuman</a>
        @endif
    </div>

    @forelse ($pengumuman as $p)
        <article class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-brand-100">
            <div class="flex items-start justify-between gap-3">
                <h2 class="text-base font-semibold">{{ $p->judul }}</h2>
                <span class="shrink-0 rounded-full bg-brand-50 px-2 py-0.5 text-xs font-medium text-brand-800 ring-1 ring-brand-200">{{ $p->labelSasaran() }}</span>
            </div>
            <p class="mt-1 text-xs text-slate-600">{{ $p->created_at->translatedFormat('d F Y, H:i') }}@if ($p->pembuat) · {{ $p->pembuat->name }}@endif</p>
            <p class="mt-3 whitespace-pre-line break-words text-sm text-slate-800">{{ $p->isi }}</p>
        </article>
    @empty
        <p class="rounded-2xl bg-white p-6 text-center text-sm text-slate-600 ring-1 ring-brand-100">Belum ada pengumuman untuk Anda.</p>
    @endforelse

    {{ $pengumuman->links() }}
</div>
