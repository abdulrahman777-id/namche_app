<div>
    <div class="mb-6 text-center">
        <h1 class="text-xl font-semibold">Ganti password</h1>
        @if (auth()->user()?->must_change_password)
            <p class="mt-1 text-sm text-slate-600">Demi keamanan, ganti password awal Anda sebelum melanjutkan.</p>
        @endif
    </div>

    <form wire:submit="simpan" class="space-y-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-brand-100">
        <div>
            <label for="passwordLama" class="mb-1 block text-sm font-medium">Password lama</label>
            <input id="passwordLama" type="password" wire:model="passwordLama" autocomplete="current-password"
                   class="block h-12 w-full rounded-lg border border-slate-300 px-3 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
            @error('passwordLama') <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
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

        <button type="submit" wire:loading.attr="disabled"
                class="h-12 w-full rounded-lg bg-brand-700 text-base font-medium text-white hover:bg-brand-800 disabled:opacity-60">
            Simpan password
        </button>
    </form>
</div>
