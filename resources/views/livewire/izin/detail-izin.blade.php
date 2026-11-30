@php
    $warna = ['diajukan' => 'bg-amber-100 text-amber-900', 'disetujui' => 'bg-green-100 text-green-900', 'ditolak' => 'bg-red-100 text-red-900', 'dibatalkan' => 'bg-slate-100 text-slate-700'][$izin->status->value];
    $warnaJam = ['menunggu' => 'bg-amber-100 text-amber-900', 'disetujui' => 'bg-green-100 text-green-900', 'ditolak' => 'bg-red-100 text-red-900'];
@endphp
<div class="space-y-4">
    <a href="{{ $pemilik ? route('izin') : route('persetujuan') }}" class="inline-flex items-center gap-1 text-sm text-brand-700 hover:underline">← {{ $pemilik ? 'Daftar izin' : 'Persetujuan izin' }}</a>

    @if (session('status'))
        <p class="rounded-lg bg-green-50 px-4 py-3 text-sm text-green-900 ring-1 ring-green-200" role="status">{{ session('status') }}</p>
    @endif

    <div class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-brand-100">
        <div class="flex items-start gap-3">
            <div class="min-w-0 flex-1">
                <h1 class="text-lg font-semibold">{{ $izin->jenis->label() }}</h1>
                <p class="text-sm text-slate-600">{{ $izin->siswa->nama }} · {{ $izin->tanggalTampil() }}</p>
            </div>
            <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-medium {{ $warna }}">{{ $izin->status->label() }}</span>
        </div>
        <p class="mt-3 whitespace-pre-line text-sm">{{ $izin->alasan }}</p>
        @if ($izin->lampiran)
            <a href="{{ route('izin.lampiran', $izin) }}" target="_blank" rel="noopener" class="mt-3 inline-flex h-10 items-center rounded-lg px-3 text-sm font-medium text-brand-800 ring-1 ring-brand-300 hover:bg-brand-50">Lihat lampiran</a>
        @endif
    </div>

    @if ($izin->jam->isNotEmpty())
        <section aria-labelledby="judul-jam" class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-brand-100">
            <h2 id="judul-jam" class="mb-2 font-semibold">Jam yang diajukan</h2>
            <ul class="divide-y divide-brand-50 text-sm">
                @foreach ($izin->jam->sortBy(fn ($j) => $j->jamPelajaran->urutan) as $j)
                    @php $g = $j->persetujuan->first(); @endphp
                    <li class="flex items-start gap-3 py-2">
                        <div class="min-w-0 flex-1">
                            <p class="font-medium">Jam ke-{{ $j->jamPelajaran->urutan }} · {{ $j->jadwal->mataPelajaran->nama }}</p>
                            <p class="text-slate-600">{{ $j->guruPengajar->nama }}
                                @if ($g) · {{ $g->keputusan }} {{ $g->waktu->format('d-m H:i') }} @endif
                            </p>
                            @if ($g?->catatan) <p class="text-slate-700">Catatan: {{ $g->catatan }}</p> @endif
                        </div>
                        <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-medium {{ $warnaJam[$j->status] }}">{{ ucfirst($j->status) }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <section aria-labelledby="judul-keputusan" class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-brand-100">
        <h2 id="judul-keputusan" class="mb-2 font-semibold">Keputusan</h2>
        @php $umum = $izin->persetujuan->filter(fn ($p) => $p->pengajuan_izin_jam_id === null); @endphp
        @forelse ($umum as $p)
            <div class="border-b border-brand-50 py-2 text-sm last:border-0">
                <p class="font-medium">{{ $p->peran_penyetuju->label() }} · {{ $p->keputusan }}</p>
                <p class="text-slate-600">{{ $p->penyetuju?->name }} · {{ $p->waktu->format('d-m-Y H:i') }}</p>
                @if ($p->catatan) <p class="mt-0.5 text-slate-700">Catatan: {{ $p->catatan }}</p> @endif
            </div>
        @empty
            <p class="text-sm text-slate-600">{{ $izin->status === \App\Enums\StatusIzin::Diajukan ? 'Menunggu keputusan.' : 'Tidak ada keputusan.' }}</p>
        @endforelse
    </section>

    @if ($bisaBatal)
        <button type="button" wire:click="batalkan" wire:confirm="Batalkan pengajuan ini?"
                class="h-12 w-full rounded-lg bg-white text-base font-medium text-red-700 ring-1 ring-red-200 hover:bg-red-50">Batalkan pengajuan</button>
    @endif
</div>
