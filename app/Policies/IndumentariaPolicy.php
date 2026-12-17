<?php

namespace App\Policies;

use App\Models\Indumentaria;
use App\Models\User;


class IndumentariaPolicy
{
    public function before(User $user): ?bool
    {
        return $user->hasRole('Admin') ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Indumentaria $indumentaria): bool
    {
        return false;
    }

    public function editarStock(User $user): bool
    {
        return false;
    }

    public function delete(User $user, Indumentaria $indumentaria): bool
    {
        return false;
    }
}
