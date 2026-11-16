<?php

namespace App\Policies;

use App\Enums\Peran;
use App\Models\Divisi;
use App\Models\User;

class DivisiPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole([Peran::AdminIt->value, Peran::Cfo->value]);
    }

    public function view(User $user, Divisi $divisi): bool
    {
        return $user->hasRole([Peran::AdminIt->value, Peran::Cfo->value]);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Peran::AdminIt->value);
    }

    public function update(User $user, Divisi $divisi): bool
    {
        return $user->hasRole(Peran::AdminIt->value);
    }

    public function delete(User $user, Divisi $divisi): bool
    {
        return false;
    }
}
