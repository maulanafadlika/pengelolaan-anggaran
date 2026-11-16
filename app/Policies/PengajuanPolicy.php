<?php

namespace App\Policies;

use App\Enums\Peran;
use App\Enums\StatusPengajuan;
use App\Models\Pengajuan;
use App\Models\User;

class PengajuanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole([Peran::Staf->value, Peran::KepalaDivisi->value, Peran::Cfo->value, Peran::Ceo->value]);
    }

    public function view(User $user, Pengajuan $pengajuan): bool
    {
        if ($user->hasRole([Peran::Cfo->value, Peran::Ceo->value])) {
            return true;
        }

        if ($user->hasRole(Peran::KepalaDivisi->value)) {
            return $pengajuan->divisi_id === $user->divisi_id;
        }

        return $pengajuan->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->hasRole([Peran::Staf->value, Peran::KepalaDivisi->value]);
    }

    public function setujui(User $user, Pengajuan $pengajuan): bool
    {
        return $user->hasRole(Peran::KepalaDivisi->value)
            && $pengajuan->divisi_id === $user->divisi_id
            && $pengajuan->status === StatusPengajuan::MenungguKadiv;
    }

    public function tolak(User $user, Pengajuan $pengajuan): bool
    {
        if ($user->hasRole(Peran::KepalaDivisi->value)) {
            return $pengajuan->divisi_id === $user->divisi_id
                && $pengajuan->status === StatusPengajuan::MenungguKadiv;
        }

        return $user->hasRole(Peran::Cfo->value) && $pengajuan->status === StatusPengajuan::MenungguCfo;
    }

    public function batalkan(User $user, Pengajuan $pengajuan): bool
    {
        return $pengajuan->user_id === $user->id && $pengajuan->status === StatusPengajuan::MenungguKadiv;
    }

    public function cairkan(User $user, Pengajuan $pengajuan): bool
    {
        return $user->hasRole(Peran::Cfo->value) && $pengajuan->status === StatusPengajuan::MenungguCfo;
    }

    public function delete(User $user, Pengajuan $pengajuan): bool
    {
        return false;
    }
}
