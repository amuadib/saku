<?php

namespace App\Policies;

use App\Models\Pengaduan;
use App\Models\User;

class PengaduanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isPetugas();
    }

    public function view(User $user, Pengaduan $pengaduan): bool
    {
        return $user->isAdmin() || ($user->isPetugas() && (int) $pengaduan->lembaga_id === (int) $user->authable?->lembaga_id);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Pengaduan $pengaduan): bool
    {
        return false;
    }

    public function delete(User $user, Pengaduan $pengaduan): bool
    {
        return $user->isAdmin();
    }
}
