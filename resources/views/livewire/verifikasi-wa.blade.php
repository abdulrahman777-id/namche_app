<div class="space-y-4">

    <div>
        <h1 class="flex items-center gap-3 text-2xl font-extrabold leading-tight text-brand-950"><span class="chip-ikon bg-daun-100 text-daun-700">@svg('heroicon-o-device-phone-mobile', 'size-6', ['aria-hidden' => 'true'])</span><span class="min-w-0">Nomor WhatsApp</span></h1>
        <p class="text-sm text-slate-600">Sekolah mengirim kabar kehadiran dan keputusan izin ke nomor ini.</p>
    </div>

    @if ($wajib)
        <p class="rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-900 ring-1 ring-amber-200" role="status">Verifikasi nomor WhatsApp diperlukan sebelum Anda melanjutkan.</p>
    @endif

    @if ($terverifikasi && $tahap === 'nomor')
        <p class="rounded-lg bg-green-50 px-4 py-3 text-sm text-green-800 ring-1 ring-green-200" role="status">
            Nomor <span class="font-semibold">{{ $nomorTersimpan }}</span> sudah terverifikasi. Anda dapat menggantinya di bawah; nomor baru perlu diverifikasi ulang.
        </p>
    @endif

    @unless ($layananSiap)
        <p class="rounded-lg bg-slate-50 px-4 py-3 text-sm text-slate-700 ring-1 ring-slate-200">Layanan WhatsApp sekolah belum aktif, sehingga kode belum dapat dikirim. Hubungi tata usaha bila Anda perlu memverifikasi nomor lebih dulu.</p>
    @endunless

    <div class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-brand-100">
        @if ($tahap === 'nomor')
            <form wire:submit="kirimKode" class="space-y-4">
                <div>
                    <label for="nomor" class="mb-1 block text-sm font-medium">Nomor WhatsApp</label>
                    <input id="nomor" type="tel" inputmode="tel" autocomplete="tel" wire:model="nomor" placeholder="081234567890"
                           class="block h-12 w-full rounded-lg border border-slate-300 px-3 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
                    <p class="mt-1 text-xs text-slate-500">Awali dengan 08 atau 62. Kode verifikasi dikirim ke nomor ini.</p>
                    @error('nomor') <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
                </div>
                <button type="submit" wire:loading.attr="disabled" @disabled(! $layananSiap)
                        class="h-12 w-full rounded-xl bg-brand-700 text-base font-bold text-white hover:bg-brand-800 disabled:opacity-60">Kirim kode verifikasi</button>
            </form>
        @else
            <form wire:submit="periksa" class="space-y-4">
                <p class="text-sm text-slate-700">Kode 6 digit dikirim ke WhatsApp <span class="font-semibold">{{ $nomor }}</span>. Berlaku {{ $masaBerlaku }} menit.
                    @if ($menunggu) Pesan sedang dalam antrean pengiriman; mohon tunggu sebentar. @endif
                </p>
                <div>
                    <label for="kode" class="mb-1 block text-sm font-medium">Kode verifikasi</label>
                    <input id="kode" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" wire:model="kode"
                           class="block h-12 w-full rounded-lg border border-slate-300 px-3 text-center text-xl tracking-[0.4em] focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
                    @error('kode') <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
                </div>
                <button type="submit" wire:loading.attr="disabled" class="h-12 w-full rounded-xl bg-brand-700 text-base font-bold text-white hover:bg-brand-800 disabled:opacity-60">Verifikasi</button>
                <div class="flex gap-2">
                    <button type="button" wire:click="kirimKode" class="h-12 flex-1 rounded-lg bg-white text-base font-medium text-brand-800 ring-1 ring-brand-300 hover:bg-brand-50">Kirim ulang kode</button>
                    <button type="button" wire:click="ubahNomor" class="h-12 flex-1 rounded-lg bg-white text-base font-medium text-brand-800 ring-1 ring-brand-300 hover:bg-brand-50">Ganti nomor</button>
                </div>
                @error('nomor') <p class="text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
            </form>
        @endif
    </div>
</div>
