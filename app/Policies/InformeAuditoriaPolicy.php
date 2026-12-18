<?php

namespace App\Policies;

use App\Models\InformeAuditoria;
use App\Models\User;

class InformeAuditoriaPolicy
{
    public function view(User $user, InformeAuditoria $informe): bool
    {
        return $informe->auditoriaProceso && $user->can('view', $informe->auditoriaProceso);
    }

    public function update(User $user, InformeAuditoria $informe): bool
    {
        return $this->view($user, $informe);
    }
}
