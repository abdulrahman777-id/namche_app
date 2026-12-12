@php
    $kosong = $harian->isEmpty() && $jam->isEmpty() && $piket->isEmpty();
    $kartuTolak = fn ($kunci) => $tolakKunci === $kunci;
@endphp
<div class="space-y-5">
    <div>
        <h1 class="flex items-center gap-3 text-2xl font-extrabold leading-tight text-brand-950"><span class="chip-ikon bg-kunyit-100 text-kunyit-700">@svg('heroicon-o-check-badge', 'size-6', ['aria-hidden' => 'true'])</span><span class="min-w-0">Persetujuan izin</span></h1>
        <p class="text-sm text-slate-600">Pengajuan yang menunggu keputusan Anda.</p>
    </div>

    @if ($pesan)
        <p class="rounded-lg bg-green-50 px-4 py-3 text-sm text-green-900 ring-1 ring-green-200" role="status">{{ $pesan }}</p>
    @endif
    @foreach (['status'] as $kunci) @error($kunci) <p class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-800 ring-1 ring-red-200" role="alert">{{ $message }}</p> @enderror @endforeach

    @if ($kosong)
        <div class="rounded-2xl bg-white p-6 text-center shadow-sm ring-1 ring-brand-100">
            <p class="font-medium">Tidak ada pengajuan yang menunggu.</p>
        </div>
    @endif

    @if ($harian->isNotEmpty())
        <section aria-labelledby="h-harian" class="space-y-2">
            <h2 id="h-harian" class="font-semibold text-brand-800">Izin harian ({{ $harian->count() }})</h2>
            @foreach ($harian as $i)
                @php $kunci = 'harian-'.$i->id; @endphp
                <article class="rounded-2xl bg-white p-4 text-sm shadow-sm ring-1 ring-brand-100">
                    <p class="font-medium"><a href="{{ route('izin.detail', $i) }}" class="text-brand-800 hover:underline">{{ $i->siswa->nama }}</a> · {{ $i->jenis->label() }}</p>
                    <p class="text-slate-600">{{ $i->tanggalTampil() }}</p>
                    <p class="mt-1 whitespace-pre-line">{{ $i->alasan }}</p>
                    @if ($i->lampiran) <a href="{{ route('izin.lampiran', $i) }}" target="_blank" rel="noopener" class="mt-1 inline-block text-brand-700 underline">Lihat lampiran</a> @endif
                    @include('livewire.izin._tombol-keputusan', ['kunci' => $kunci])
                </article>
            @endforeach
        </section>
    @endif

    @if ($jam->isNotEmpty())
        <section aria-labelledby="h-jam" class="space-y-2">
            <h2 id="h-jam" class="font-semibold text-brand-800">Izin tidak mengikuti pelajaran — jam yang Anda ajar ({{ $jam->count() }})</h2>
            @foreach ($jam as $j)
                @php $kunci = 'jam-'.$j->id; @endphp
                <article class="rounded-2xl bg-white p-4 text-sm shadow-sm ring-1 ring-brand-100">
                    <p class="font-medium"><a href="{{ route('izin.detail', $j->pengajuan) }}" class="text-brand-800 hover:underline">{{ $j->pengajuan->siswa->nama }}</a> · {{ $j->jadwal->kelas->nama }}</p>
                    <p class="text-slate-600">{{ $j->pengajuan->tanggal_mulai->translatedFormat('l, d-m-Y') }} · jam ke-{{ $j->jamPelajaran->urutan }} ({{ $j->jadwal->mataPelajaran->nama }})</p>
                    <p class="mt-1 whitespace-pre-line">{{ $j->pengajuan->alasan }}</p>
                    @include('livewire.izin._tombol-keputusan', ['kunci' => $kunci])
                </article>
            @endforeach
        </section>
    @endif

    @if ($piket->isNotEmpty())
        <section aria-labelledby="h-piket" class="space-y-2">
            <h2 id="h-piket" class="font-semibold text-brand-800">Guru piket ({{ $piket->count() }})</h2>
            <p class="text-xs text-slate-600">Satu persetujuan Anda mencakup semua jam pada pengajuan.</p>
            @foreach ($piket as $i)
                @php $kunci = 'piket-'.$i->id; @endphp
                <article class="rounded-2xl bg-white p-4 text-sm shadow-sm ring-1 ring-brand-100">
                    <p class="font-medium"><a href="{{ route('izin.detail', $i) }}" class="text-brand-800 hover:underline">{{ $i->siswa->nama }}</a> · {{ $i->tanggal_mulai->translatedFormat('l, d-m-Y') }}</p>
                    <p class="text-slate-600">Jam ke-{{ $i->jam->map(fn ($x) => $x->jamPelajaran->urutan)->sort()->join(', ') }}</p>
                    <p class="mt-1 whitespace-pre-line">{{ $i->alasan }}</p>
                    @include('livewire.izin._tombol-keputusan', ['kunci' => $kunci])
                </article>
            @endforeach
        </section>
    @endif

    @if ($riwayat->isNotEmpty())
        <section aria-labelledby="h-riwayat" class="space-y-1">
            <h2 id="h-riwayat" class="font-semibold text-slate-700">Keputusan terakhir Anda</h2>
            <ul class="rounded-2xl bg-white p-3 text-sm shadow-sm ring-1 ring-brand-100">
                @foreach ($riwayat as $r)
                    <li class="flex justify-between gap-2 border-b border-brand-50 py-1.5 last:border-0">
                        <span class="truncate">{{ $r->pengajuan->siswa->nama }} · {{ $r->peran_penyetuju->label() }}</span>
                        <span class="shrink-0 {{ $r->keputusan === 'disetujui' ? 'text-green-800' : 'text-red-800' }}">{{ $r->keputusan }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</div>
