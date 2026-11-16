<?php

namespace App\Policies;

use App\Enums\Peran;
use App\Models\KategoriPos;
use App\Models\User;

class KategoriPosPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole([Peran::AdminIt->value, Peran::Cfo->value]);
    }

    public function view(User $user, KategoriPos $kategoriPos): bool
    {
        return $user->hasRole([Peran::AdminIt->value, Peran::Cfo->value]);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Peran::AdminIt->value);
    }

    public function update(User $user, KategoriPos $kategoriPos): bool
    {
        return $user->hasRole(Peran::AdminIt->value);
    }

    public function delete(User $user, KategoriPos $kategoriPos): bool
    {
        return false;
    }
}
