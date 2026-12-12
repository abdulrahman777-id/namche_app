<div>
    <div class="mb-7 text-center text-white">
        <span class="mx-auto mb-4 flex size-24 items-center justify-center rounded-full bg-white shadow-lg shadow-brand-950/25 ring-4 ring-white/30">
            <img src="{{ asset('images/logo-sman6.png') }}" alt="Logo SMAN 6 Yogyakarta" width="80" height="80" class="size-20 object-contain">
        </span>
        <h1 class="text-2xl font-extrabold leading-tight sm:text-[1.7rem]">Aplikasi Sekolah<br>SMAN 6 Yogyakarta</h1>
        <p class="mt-2 text-sm text-brand-100">Presensi, izin, dan kabar sekolah dalam satu tempat.</p>
    </div>

    @if (session('status'))
        <p class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-800 ring-1 ring-green-200" role="status">{{ session('status') }}</p>
    @endif

    <form wire:submit="masuk" class="space-y-4 rounded-3xl bg-white p-6 shadow-xl shadow-brand-950/10 ring-1 ring-brand-100">
        <div>
            <label for="identitas" class="mb-1 block text-sm font-semibold text-brand-950">Username atau email</label>
            <div class="relative">
                @svg('heroicon-o-user', 'pointer-events-none absolute left-3.5 top-1/2 size-5 -translate-y-1/2 text-slate-400', ['aria-hidden' => 'true'])
                <input id="identitas" type="text" wire:model="identitas" autocomplete="username"
                       inputmode="text" autocapitalize="none" autofocus
                       class="block h-12 w-full rounded-xl border border-slate-300 bg-slate-50/60 pl-11 pr-3 text-base focus:border-brand-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-600/30">
            </div>
            <p class="mt-1 text-xs text-slate-500">Orang tua: NIS anak. Siswa: NISN. Guru: NIP atau email.</p>
            @error('identitas') <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="password" class="mb-1 block text-sm font-semibold text-brand-950">Password</label>
            <div class="relative">
                @svg('heroicon-o-lock-closed', 'pointer-events-none absolute left-3.5 top-1/2 size-5 -translate-y-1/2 text-slate-400', ['aria-hidden' => 'true'])
                <input id="password" type="password" wire:model="password" autocomplete="current-password"
                       class="block h-12 w-full rounded-xl border border-slate-300 bg-slate-50/60 pl-11 pr-3 text-base focus:border-brand-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-600/30">
            </div>
            @error('password') <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
        </div>

        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" wire:model="ingat" class="size-4 rounded border-slate-300">
            Ingat saya di perangkat ini
        </label>

        <button type="submit" wire:loading.attr="disabled"
                class="flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-brand-700 text-base font-bold text-white shadow-md shadow-brand-700/25 hover:bg-brand-800 disabled:opacity-60">
            Masuk
            @svg('heroicon-m-arrow-right', 'size-5', ['aria-hidden' => 'true'])
        </button>
        <p class="text-center text-sm"><a href="{{ route('lupa.password') }}" class="font-semibold text-brand-700 underline decoration-kunyit-400 decoration-2 underline-offset-4 hover:text-brand-900">Lupa password? (orang tua)</a></p>
    </form>
</div>
