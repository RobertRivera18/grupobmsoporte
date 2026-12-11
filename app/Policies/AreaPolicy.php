<?php

namespace App\Policies;

use App\Models\Area;
use App\Models\User;

/**
 * El rol Admin pasa todas las habilidades (before). Ojo: Gate::after del
 * AppServiceProvider NO sirve aquí, solo actúa cuando la policy devuelve null.
 */
class AreaPolicy
{
    public function before(User $user): ?bool
    {
        return $user->hasRole('Admin') ? true : null;
    }

    /** Listado: quien tiene el menú de gestión o es responsable de alguna área. */
    public function viewAny(User $user): bool
    {
        return $user->can('Gestion de cuadrillas')
            || Area::where('responsable_id', $user->id)->exists();
    }

    /** Detalle e indicadores: solo el responsable del área. */
    public function view(User $user, Area $area): bool
    {
        return (int) $area->responsable_id === (int) $user->id;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Area $area): bool
    {
        return false;
    }

    public function delete(User $user, Area $area): bool
    {
        return false;
    }

    /** El responsable puede registrar indicadores en su área. */
    public function crearIndicador(User $user, Area $area): bool
    {
        return $this->view($user, $area);
    }

    /** Editar o eliminar indicadores queda reservado al Admin. */
    public function gestionarIndicadores(User $user, Area $area): bool
    {
        return false;
    }
}
