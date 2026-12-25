<?php

namespace App\Policies;

use App\Models\Transaksi;
use App\Models\User;

class TransaksiPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isPetugas();
    }

    public function view(User $user, Transaksi $transaksi): bool
    {
        return $user->isAdmin() || ($user->isPetugas() && (int) substr($transaksi->kode, 3, 1) === (int) $user->authable?->lembaga_id);
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isTataUsaha();
    }

    public function update(User $user, Transaksi $transaksi): bool
    {
        return $user->isAdmin() || ($user->isTataUsaha() && (int) substr($transaksi->kode, 3, 1) === (int) $user->authable?->lembaga_id);
    }

    public function delete(User $user, Transaksi $transaksi): bool
    {
        return $user->isAdmin() || ($user->isTataUsaha() && (int) substr($transaksi->kode, 3, 1) === (int) $user->authable?->lembaga_id);
    }
}
