<x-filament-panels::page>
    @php($ringkasan = $this->ringkasan())

    @foreach ($ringkasan['peringatan'] as $teks)
        <div class="rounded-lg bg-warning-50 p-4 text-sm text-warning-800 ring-1 ring-warning-200 dark:bg-warning-950 dark:text-warning-200 dark:ring-warning-800" role="status">{{ $teks }}</div>
    @endforeach

    <div class="grid grid-cols-3 gap-4 text-center">
        <div class="rounded-lg bg-white p-4 ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10"><p class="text-2xl font-semibold">{{ $ringkasan['menunggu'] }}</p><p class="text-sm text-gray-500">Menunggu</p></div>
        <div class="rounded-lg bg-white p-4 ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10"><p class="text-2xl font-semibold">{{ $ringkasan['terkirim'] }}</p><p class="text-sm text-gray-500">Terkirim</p></div>
        <div class="rounded-lg bg-white p-4 ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10"><p class="text-2xl font-semibold">{{ $ringkasan['gagal'] }}</p><p class="text-sm text-gray-500">Gagal</p></div>
    </div>

    <form wire:submit="simpan" class="space-y-6">
        {{ $this->form }}

        <x-filament::button type="submit">Simpan pengaturan</x-filament::button>
    </form>
</x-filament-panels::page>
