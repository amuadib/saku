<?php

namespace App\Policies;

use App\Models\Pembelian;
use App\Models\User;

class PembelianPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isPetugas();
    }

    public function view(User $user, Pembelian $pembelian): bool
    {
        return $user->isAdmin() || ($user->isPetugas() && (int) substr($pembelian->kode, 2, 1) === (int) $user->authable?->lembaga_id);
    }

    public function create(User $user): bool
    {
        return !$user->isKepala() && $user->isPetugas();
    }

    public function update(User $user, Pembelian $pembelian): bool
    {
        return $user->isAdmin() || (!$user->isKepala() && $user->isPetugas() && (int) substr($pembelian->kode, 2, 1) === (int) $user->authable?->lembaga_id);
    }

    public function delete(User $user, Pembelian $pembelian): bool
    {
        return $user->isAdmin() || ($user->isTataUsaha() && (int) substr($pembelian->kode, 2, 1) === (int) $user->authable?->lembaga_id);
    }
}
