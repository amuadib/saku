<?php

namespace App\Policies;

use App\Models\Penjualan;
use App\Models\User;

class PenjualanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isPetugas();
    }

    public function view(User $user, Penjualan $penjualan): bool
    {
        return $user->isAdmin() || ($user->isPetugas() && (int) substr($penjualan->kode, 2, 1) === (int) $user->authable?->lembaga_id);
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isTataUsaha();
    }

    public function update(User $user, Penjualan $penjualan): bool
    {
        return $user->isAdmin() || ($user->isTataUsaha() && (int) substr($penjualan->kode, 2, 1) === (int) $user->authable?->lembaga_id);
    }

    public function delete(User $user, Penjualan $penjualan): bool
    {
        return $user->isAdmin();
    }
}
