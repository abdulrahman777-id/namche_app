<x-filament-panels::page>
    <x-filament::section heading="Modul aplikasi" description="Modul yang dimatikan hilang dari menu semua pengguna dan alamatnya ditolak. Data modul tidak dihapus.">
        <ul style="display:flex;flex-direction:column;gap:1rem">
            @foreach ($this->modul() as $m)
                <li style="display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap">
                    <span style="max-width:42rem">
                        <strong>{{ $m['nama'] }}</strong>
                        <x-filament::badge :color="$m['aktif'] ? 'success' : 'gray'" style="display:inline-flex;margin-left:.5rem">
                            {{ $m['aktif'] ? 'Menyala' : 'Mati' }}
                        </x-filament::badge>
                        <span class="fi-section-header-description" style="display:block">
                            {{ $m['deskripsi'] }}
                            @if ($m['bisaDitugaskan'])
                                &middot; {{ $m['ditugaskan'] }} akun ditugaskan (atur di Akun &rarr; Data akun &rarr; Atur modul)
                            @else
                                &middot; Otomatis untuk peran yang berhak
                            @endif
                        </span>
                    </span>
                    <x-filament::button size="sm" :color="$m['aktif'] ? 'danger' : 'primary'" wire:click="ubah('{{ $m['kunci'] }}')"
                        wire:confirm="{{ $m['aktif'] ? 'Matikan modul '.$m['nama'].'? Menunya hilang untuk semua pengguna.' : 'Nyalakan modul '.$m['nama'].'?' }}">
                        {{ $m['aktif'] ? 'Matikan' : 'Nyalakan' }}
                    </x-filament::button>
                </li>
            @endforeach
        </ul>
    </x-filament::section>
</x-filament-panels::page>
