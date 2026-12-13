<x-filament-panels::page>
    <div class="grid grid-cols-2 gap-4">
        <x-filament::section>
            <x-slot name="heading">Total Kas Masuk</x-slot>
            @if ($this->isDivisiTerpilih())
                <span>–</span>
                <p style="font-size: .8125rem; color: #6b7280; margin-top: .25rem;">Kas masuk adalah kas kantor, tidak dibagi per divisi</p>
            @else
                {{ \App\Services\Rupiah::format($this->getTotalKasMasuk()) }}
            @endif
        </x-filament::section>
        <x-filament::section>
            <x-slot name="heading">{{ $this->getLabelTotalKasKeluar() }}</x-slot>
            {{ \App\Services\Rupiah::format($this->getTotalKasKeluar()) }}
        </x-filament::section>
    </div>

    {{ $this->table }}
</x-filament-panels::page>
