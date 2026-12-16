<?php

namespace App\Policies;

use App\Models\SolicitudDesvinculacion;
use App\Models\User;

/**
 * Permisos del módulo de desvinculación. Cada área gestiona su parte:
 * Talento Humano (credencial/uniforme), Sistemas (equipos) y Bodega (descuentos).
 * Nota: Gate::after concede todo a Admin.
 */
class SolicitudDesvinculacionPolicy
{
    private const ROLES_TTHH = ['Admin', 'Talento Humano', 'Talento Humano UIO'];
    private const ROLES_SISTEMAS = ['Admin'];
    private const ROLES_BODEGA = ['Admin', 'Bodega', 'BodegaUIO'];

    public function gestionarTalentoHumano(User $user): bool
    {
        return $user->hasAnyRole(self::ROLES_TTHH);
    }

    public function gestionarSistemas(User $user): bool
    {
        return $user->hasAnyRole(self::ROLES_SISTEMAS);
    }

    public function gestionarBodega(User $user): bool
    {
        return $user->hasAnyRole(self::ROLES_BODEGA);
    }

    /** Página de bodega: la gestiona Bodega y la consultan quienes ven el detalle. */
    public function verBodega(User $user): bool
    {
        return $user->hasAnyRole(array_merge(self::ROLES_BODEGA, self::ROLES_TTHH));
    }

    public function view(User $user, SolicitudDesvinculacion $solicitud): bool
    {
        return $user->hasAnyRole(self::ROLES_TTHH);
    }

    public function delete(User $user, SolicitudDesvinculacion $solicitud): bool
    {
        return $user->hasRole('Admin');
    }
}
