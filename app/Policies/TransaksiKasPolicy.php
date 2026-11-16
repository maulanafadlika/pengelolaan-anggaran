<?php

namespace App\Policies;

use App\Enums\Peran;
use App\Models\TransaksiKas;
use App\Models\User;

class TransaksiKasPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole([Peran::Cfo->value, Peran::Ceo->value]);
    }

    public function view(User $user, TransaksiKas $transaksiKas): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Peran::Cfo->value);
    }

    public function pembalik(User $user, TransaksiKas $transaksiKas): bool
    {
        return $user->hasRole(Peran::Cfo->value);
    }

    public function update(User $user, TransaksiKas $transaksiKas): bool
    {
        return false;
    }

    public function delete(User $user, TransaksiKas $transaksiKas): bool
    {
        return false;
    }
}
