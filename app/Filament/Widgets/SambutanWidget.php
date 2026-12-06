<?php

namespace App\Filament\Widgets;

use App\Models\User;
use Filament\Widgets\Widget;

class SambutanWidget extends Widget
{
    protected static ?int $sort = -1;

    // Widget Filament lazy-load bawaan akan mengirim isinya lewat Livewire AJAX
    // setelah render pertama, sehingga <script> jam realtime di view tidak pernah
    // dieksekusi browser. Dimatikan supaya tampil langsung di HTML awal.
    protected static ?bool $isLazyLoaded = false;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.sambutan';

    protected function getViewData(): array
    {
        // Dimuat ulang eksplisit (bukan auth()->user() langsung): pada render pertama
        // halaman, instance pengguna yang di-cache guard kadang belum membawa semua
        // kolom (strict mode melempar MissingAttributeException saat divisi_id diakses).
        $pengguna = User::with('divisi')->findOrFail(auth()->id());
        $jam = now()->hour;

        return [
            'sapaan' => match (true) {
                $jam >= 4 && $jam < 11 => 'Selamat pagi',
                $jam >= 11 && $jam < 15 => 'Selamat siang',
                $jam >= 15 && $jam < 19 => 'Selamat sore',
                default => 'Selamat malam',
            },
            'nama' => $pengguna->name,
            'divisi' => $pengguna->divisi?->nama,
            'tanggal' => now()->translatedFormat('d M Y'),
            'jamAwal' => now()->format('H:i:s'),
        ];
    }
}
