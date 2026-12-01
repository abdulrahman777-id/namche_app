<div>
    <div class="mb-6 text-center">
        <img src="{{ asset('images/logo-sman6.png') }}" alt="Logo SMAN 6 Yogyakarta" width="96" height="96" class="mx-auto mb-3 size-24 object-contain">
        <h1 class="text-xl font-semibold">Aplikasi Sekolah SMAN 6 Yogyakarta</h1>
        <p class="mt-1 text-sm text-slate-600">Masuk untuk melanjutkan.</p>
    </div>

    @if (session('status'))
        <p class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-800 ring-1 ring-green-200" role="status">{{ session('status') }}</p>
    @endif

    <form wire:submit="masuk" class="space-y-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-brand-100">
        <div>
            <label for="identitas" class="mb-1 block text-sm font-medium">Username atau email</label>
            <input id="identitas" type="text" wire:model="identitas" autocomplete="username"
                   inputmode="text" autocapitalize="none" autofocus
                   class="block h-12 w-full rounded-lg border border-slate-300 px-3 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
            <p class="mt-1 text-xs text-slate-500">Orang tua: NIS anak. Siswa: NISN. Guru: NIP atau email.</p>
            @error('identitas') <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="password" class="mb-1 block text-sm font-medium">Password</label>
            <input id="password" type="password" wire:model="password" autocomplete="current-password"
                   class="block h-12 w-full rounded-lg border border-slate-300 px-3 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
            @error('password') <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
        </div>

        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" wire:model="ingat" class="size-4 rounded border-slate-300">
            Ingat saya di perangkat ini
        </label>

        <button type="submit" wire:loading.attr="disabled"
                class="h-12 w-full rounded-lg bg-brand-700 text-base font-medium text-white hover:bg-brand-800 disabled:opacity-60">
            Masuk
        </button>
        <p class="text-center text-sm"><a href="{{ route('lupa.password') }}" class="text-brand-800 underline">Lupa password? (orang tua)</a></p>
    </form>
</div>
