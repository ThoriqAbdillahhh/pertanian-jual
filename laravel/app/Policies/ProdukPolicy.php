<?php

namespace App\Policies;

use App\Models\Produk;
use App\Models\User;

class ProdukPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'petani']);
    }

    public function view(User $user, Produk $produk): bool
    {
        return $user->hasRole('admin')
            || ($user->hasRole('petani') && $produk->kelompokTani?->user_id === $user->id);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'petani']);
    }

    public function update(User $user, Produk $produk): bool
    {
        return $this->view($user, $produk);
    }

    public function delete(User $user, Produk $produk): bool
    {
        return $this->view($user, $produk);
    }
}
