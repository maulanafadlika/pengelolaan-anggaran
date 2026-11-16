<?php

namespace App\Services;

use App\Models\User;
use Filament\Notifications\Notification;

class NotifikasiStatus
{
    public function kePengguna(User $penerima, string $judul): void
    {
        $this->kirim($penerima, $judul);
    }

    public function kePeran(string $peran, string $judul): void
    {
        User::whereHas('roles', fn ($q) => $q->where('name', $peran))
            ->get()
            ->each(fn (User $penerima) => $this->kirim($penerima, $judul));
    }

    public function kePeranDiDivisi(string $peran, int $divisiId, string $judul): void
    {
        User::where('divisi_id', $divisiId)
            ->whereHas('roles', fn ($q) => $q->where('name', $peran))
            ->get()
            ->each(fn (User $penerima) => $this->kirim($penerima, $judul));
    }

    protected function kirim(User $penerima, string $judul): void
    {
        Notification::make()
            ->title($judul)
            ->sendToDatabase($penerima);
    }
}
