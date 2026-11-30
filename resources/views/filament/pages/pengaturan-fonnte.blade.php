<x-filament-panels::page>
    @php($ringkasan = $this->ringkasan())

    @foreach ($ringkasan['peringatan'] as $teks)
        <x-filament::section icon="heroicon-o-exclamation-triangle" icon-color="warning">
            <span role="status">{{ $teks }}</span>
        </x-filament::section>
    @endforeach

    <div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:1rem;text-align:center">
        <x-filament::section>
            <p style="font-size:1.5rem;font-weight:600">{{ $ringkasan['menunggu'] }}</p>
            <p class="fi-section-header-description">Menunggu</p>
        </x-filament::section>
        <x-filament::section>
            <p style="font-size:1.5rem;font-weight:600">{{ $ringkasan['terkirim'] }}</p>
            <p class="fi-section-header-description">Terkirim</p>
        </x-filament::section>
        <x-filament::section>
            <p style="font-size:1.5rem;font-weight:600">{{ $ringkasan['gagal'] }}</p>
            <p class="fi-section-header-description">Gagal</p>
        </x-filament::section>
    </div>

    <form wire:submit="simpan" style="display:flex;flex-direction:column;gap:1.5rem">
        {{ $this->form }}

        <div>
            <x-filament::button type="submit">Simpan pengaturan</x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
