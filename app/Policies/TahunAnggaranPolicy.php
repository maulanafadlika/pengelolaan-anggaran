<?php

namespace App\Policies;

use App\Enums\Peran;
use App\Enums\StatusTahunAnggaran;
use App\Models\TahunAnggaran;
use App\Models\User;

class TahunAnggaranPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole([Peran::KepalaDivisi->value, Peran::Cfo->value, Peran::Ceo->value]);
    }

    public function view(User $user, TahunAnggaran $tahunAnggaran): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Peran::Cfo->value);
    }

    public function ajukanKeCeo(User $user, TahunAnggaran $tahunAnggaran): bool
    {
        return $user->hasRole(Peran::Cfo->value)
            && $tahunAnggaran->status === StatusTahunAnggaran::Penyusunan;
    }

    public function tetapkan(User $user, TahunAnggaran $tahunAnggaran): bool
    {
        return $user->hasRole(Peran::Ceo->value)
            && $tahunAnggaran->status === StatusTahunAnggaran::Diajukan;
    }

    public function kembalikan(User $user, TahunAnggaran $tahunAnggaran): bool
    {
        return $user->hasRole(Peran::Ceo->value)
            && $tahunAnggaran->status === StatusTahunAnggaran::Diajukan;
    }

    public function tutup(User $user, TahunAnggaran $tahunAnggaran): bool
    {
        return $user->hasRole(Peran::Ceo->value)
            && $tahunAnggaran->status === StatusTahunAnggaran::Aktif;
    }
}
