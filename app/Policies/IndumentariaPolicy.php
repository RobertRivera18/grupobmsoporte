<?php

namespace App\Policies;

use App\Models\Indumentaria;
use App\Models\User;

/**
 * El rol Admin pasa todas las habilidades (before). Gate::after del
 * AppServiceProvider no sirve aquí: solo actúa cuando la policy devuelve null.
 *
 * Crear/editar el catálogo queda abierto a cualquier usuario autenticado del
 * panel (comportamiento previo); el stock solo lo fija el Admin, el resto de
 * usuarios lo mueve mediante ingresos, entregas, devoluciones y traslados.
 */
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
        return true;
    }

    public function update(User $user, Indumentaria $indumentaria): bool
    {
        return true;
    }

    /** Fijar el stock a mano (al crear/editar). */
    public function editarStock(User $user): bool
    {
        return false;
    }

    public function delete(User $user, Indumentaria $indumentaria): bool
    {
        return false;
    }
}
