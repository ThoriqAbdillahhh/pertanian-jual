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
            || $this->ownsApprovedGroup($user, $produk);
    }

    public function create(User $user): bool
    {
        return $user->hasRole('admin')
            || ($user->hasRole('petani') && $user->kelompokTani?->status_verifikasi === 'disetujui');
    }

    public function update(User $user, Produk $produk): bool
    {
        return $this->view($user, $produk);
    }

    public function delete(User $user, Produk $produk): bool
    {
        return $user->hasRole('admin');
    }

    private function ownsApprovedGroup(User $user, Produk $produk): bool
    {
        return $user->hasRole('petani')
            && $produk->kelompok_tani_id === $user->kelompokTani?->id
            && $user->kelompokTani?->status_verifikasi === 'disetujui';
    }
}
