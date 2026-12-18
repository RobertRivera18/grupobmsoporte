<?php

namespace App\Policies;

use App\Models\Auditoria;
use App\Models\User;

/**
 * Admin y LiderAuditorias gestionan auditorías; los auditores solo las consultan.
 * (Admin además pasa por Gate::after en AppServiceProvider.)
 */
class AuditoriaPolicy
{
    public const GESTORES = ['Admin', 'LiderAuditorias'];

    /** El acceso al módulo ya lo controla el permiso "Auditorias" en la ruta. */
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Auditoria $auditoria): bool
    {
        return $user->hasAnyRole([...self::GESTORES, 'Auditor']);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(self::GESTORES);
    }

    public function update(User $user, Auditoria $auditoria): bool
    {
        return $user->hasAnyRole(self::GESTORES);
    }

    public function delete(User $user, Auditoria $auditoria): bool
    {
        return $user->hasAnyRole(self::GESTORES);
    }
}
