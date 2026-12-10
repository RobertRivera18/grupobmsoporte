<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Vehiculo;

class VehiculoPolicy
{
    /**
     * Solo el rol Admin puede editar los datos del vehículo
     * (placa, marca, modelo, color y fecha de matriculación).
     */
    public function update(User $user, Vehiculo $vehiculo): bool
    {
        return $user->hasRole('Admin');
    }
}
