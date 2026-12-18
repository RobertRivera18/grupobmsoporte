<?php

namespace App\Policies;

use App\Models\AuditoriaProceso;
use App\Models\User;

/**
 * Los gestores (Admin, LiderAuditorias) administran procesos; el auditor asignado
 * puede ver el proceso y redactar su informe.
 */
class AuditoriaProcesoPolicy
{
    public function view(User $user, AuditoriaProceso $proceso): bool
    {
        return $user->hasAnyRole(AuditoriaPolicy::GESTORES) || $user->id === $proceso->auditor_id;
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(AuditoriaPolicy::GESTORES);
    }

    /** Redactar / editar el informe del proceso. */
    public function update(User $user, AuditoriaProceso $proceso): bool
    {
        return $this->view($user, $proceso);
    }

    public function delete(User $user, AuditoriaProceso $proceso): bool
    {
        return $user->hasAnyRole(AuditoriaPolicy::GESTORES);
    }
}
