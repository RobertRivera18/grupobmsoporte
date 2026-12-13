<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Vehiculo;

class VehiculoPolicy
{
   
    public function update(User $user, Vehiculo $vehiculo): bool
    {
        return $user->hasRole('Admin');
    }
}
