<?php

namespace App\Policies;

use App\Enums\Peran;
use App\Models\PosAnggaran;
use App\Models\User;

class PosAnggaranPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole([Peran::KepalaDivisi->value, Peran::Cfo->value, Peran::Ceo->value]);
    }

    public function view(User $user, PosAnggaran $posAnggaran): bool
    {
        if ($user->hasRole(Peran::KepalaDivisi->value)) {
            return $posAnggaran->anggaranDivisi->divisi_id === $user->divisi_id;
        }

        return $user->hasRole([Peran::Cfo->value, Peran::Ceo->value]);
    }
}
