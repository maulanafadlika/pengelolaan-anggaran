<?php

namespace App\Policies;

use App\Enums\Peran;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole([Peran::AdminIt->value, Peran::Cfo->value]);
    }

    public function view(User $user, User $model): bool
    {
        return $user->hasRole([Peran::AdminIt->value, Peran::Cfo->value]);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Peran::AdminIt->value);
    }

    public function update(User $user, User $model): bool
    {
        return $user->hasRole(Peran::AdminIt->value);
    }

    public function delete(User $user, User $model): bool
    {
        return false;
    }
}
