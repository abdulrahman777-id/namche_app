<div>
    <div class="mb-7 text-center text-white">
        <h1 class="text-2xl font-extrabold">Lupa password</h1>
        <p class="mt-2 text-sm text-brand-100">Khusus akun orang tua yang nomor WhatsApp-nya sudah terverifikasi.</p>
    </div>

    <div class="space-y-4 rounded-3xl bg-white p-6 shadow-xl shadow-brand-950/10 ring-1 ring-brand-100">
        @if ($tahap === 'identitas')
            <form wire:submit="minta" class="space-y-4">
                <div>
                    <label for="identitas" class="mb-1 block text-sm font-medium">NIS anak (username)</label>
                    <input id="identitas" type="text" wire:model="identitas" autocomplete="username" inputmode="text" autocapitalize="none" autofocus
                           class="block h-12 w-full rounded-lg border border-slate-300 px-3 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
                    @error('identitas') <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
                </div>
                <button type="submit" wire:loading.attr="disabled" class="h-12 w-full rounded-xl bg-brand-700 text-base font-bold text-white hover:bg-brand-800 disabled:opacity-60">Kirim kode ke WhatsApp</button>
                <p class="text-xs text-slate-600">Akun siswa dan guru: hubungi tata usaha untuk mengatur ulang password.</p>
            </form>
        @else
            <form wire:submit="ubah" class="space-y-4">
                <p class="rounded-lg bg-brand-50 px-3 py-2 text-sm text-slate-800 ring-1 ring-brand-100" role="status">Jika akun ditemukan dan nomor WhatsApp-nya sudah terverifikasi, kode 6 digit telah dikirim (berlaku {{ \App\Services\Fonnte\ResetPasswordWa::BERLAKU_MENIT }} menit). Belum menerima? Tunggu 1–2 menit, lalu minta ulang. Bila tetap tidak ada, hubungi tata usaha.</p>
                <div>
                    <label for="kode" class="mb-1 block text-sm font-medium">Kode dari WhatsApp</label>
                    <input id="kode" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" wire:model="kode"
                           class="block h-12 w-full rounded-lg border border-slate-300 px-3 text-center text-xl tracking-[0.4em] focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
                    @error('kode') <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="passwordBaru" class="mb-1 block text-sm font-medium">Password baru</label>
                    <input id="passwordBaru" type="password" wire:model="passwordBaru" autocomplete="new-password"
                           class="block h-12 w-full rounded-lg border border-slate-300 px-3 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
                    <p class="mt-1 text-xs text-slate-500">Minimal 8 karakter.</p>
                    @error('passwordBaru') <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="passwordBaru_confirmation" class="mb-1 block text-sm font-medium">Ulangi password baru</label>
                    <input id="passwordBaru_confirmation" type="password" wire:model="passwordBaru_confirmation" autocomplete="new-password"
                           class="block h-12 w-full rounded-lg border border-slate-300 px-3 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
                </div>
                <button type="submit" wire:loading.attr="disabled" class="h-12 w-full rounded-xl bg-brand-700 text-base font-bold text-white hover:bg-brand-800 disabled:opacity-60">Simpan password baru</button>
                <button type="button" wire:click="ulang" class="h-12 w-full rounded-lg bg-white text-base font-medium text-brand-800 ring-1 ring-brand-300 hover:bg-brand-50">Minta kode ulang / ganti NIS</button>
            </form>
        @endif
    </div>

    <p class="mt-4 text-center text-sm"><a href="{{ route('masuk') }}" class="text-brand-800 underline">Kembali ke halaman masuk</a></p>
</div>
