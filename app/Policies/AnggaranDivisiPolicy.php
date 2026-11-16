<?php

namespace App\Policies;

use App\Enums\Peran;
use App\Enums\StatusRab;
use App\Models\AnggaranDivisi;
use App\Models\User;

class AnggaranDivisiPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole([Peran::KepalaDivisi->value, Peran::Cfo->value, Peran::Ceo->value]);
    }

    public function view(User $user, AnggaranDivisi $anggaranDivisi): bool
    {
        if ($user->hasRole(Peran::KepalaDivisi->value)) {
            return $anggaranDivisi->divisi_id === $user->divisi_id;
        }

        return $user->hasRole([Peran::Cfo->value, Peran::Ceo->value]);
    }

    public function update(User $user, AnggaranDivisi $anggaranDivisi): bool
    {
        return $user->hasRole(Peran::KepalaDivisi->value)
            && $anggaranDivisi->divisi_id === $user->divisi_id
            && in_array($anggaranDivisi->status, [StatusRab::Draf, StatusRab::Dikembalikan], true);
    }

    public function kirim(User $user, AnggaranDivisi $anggaranDivisi): bool
    {
        return $this->update($user, $anggaranDivisi);
    }

    public function setujui(User $user, AnggaranDivisi $anggaranDivisi): bool
    {
        return $user->hasRole(Peran::Cfo->value) && $anggaranDivisi->status === StatusRab::Dikirim;
    }

    public function kembalikan(User $user, AnggaranDivisi $anggaranDivisi): bool
    {
        return $this->setujui($user, $anggaranDivisi);
    }

    public function delete(User $user, AnggaranDivisi $anggaranDivisi): bool
    {
        return false;
    }
}
