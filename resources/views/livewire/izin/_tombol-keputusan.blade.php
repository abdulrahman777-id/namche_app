@if ($tolakKunci === $kunci)
    <form wire:submit="tolak" class="mt-3 space-y-2">
        <label for="catatan-{{ $kunci }}" class="block text-sm font-medium">Catatan penolakan <span class="text-red-700" aria-hidden="true">*</span></label>
        <textarea id="catatan-{{ $kunci }}" wire:model="catatan" rows="2" class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30"></textarea>
        @error('catatan') <p class="text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
        <div class="flex gap-2">
            <button type="button" wire:click="batalTolak" class="h-11 flex-1 rounded-lg bg-white text-sm font-medium ring-1 ring-brand-300 hover:bg-brand-50">Batal</button>
            <button type="submit" class="h-11 flex-1 rounded-lg bg-red-700 text-sm font-medium text-white hover:bg-red-800">Tolak</button>
        </div>
    </form>
@else
    <div class="mt-3 flex gap-2">
        <button type="button" wire:click="mulaiTolak('{{ $kunci }}')" class="h-11 flex-1 rounded-lg bg-white text-sm font-medium text-red-700 ring-1 ring-red-200 hover:bg-red-50">Tolak</button>
        <button type="button" wire:click="setujui('{{ $kunci }}')" wire:loading.attr="disabled" class="h-11 flex-1 rounded-lg bg-brand-700 text-sm font-medium text-white hover:bg-brand-800 disabled:opacity-60">Setujui</button>
    </div>
@endif
