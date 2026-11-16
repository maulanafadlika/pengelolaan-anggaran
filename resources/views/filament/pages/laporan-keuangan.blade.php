<x-filament-panels::page>
    <div class="grid grid-cols-2 gap-4">
        <x-filament::section>
            <x-slot name="heading">Total Kas Masuk</x-slot>
            {{ \App\Services\Rupiah::format($this->getTotalKasMasuk()) }}
        </x-filament::section>
        <x-filament::section>
            <x-slot name="heading">Total Kas Keluar</x-slot>
            {{ \App\Services\Rupiah::format($this->getTotalKasKeluar()) }}
        </x-filament::section>
    </div>

    {{ $this->table }}
</x-filament-panels::page>
