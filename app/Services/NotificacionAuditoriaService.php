<?php

namespace App\Services;

use App\Models\AuditoriaProceso;
use App\Notifications\AuditorAsignado;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Avisa a los participantes de un proceso y guarda el resultado del correo en
 * el campo "correo" de la propia notificación (data), sin columnas adicionales.
 */
class NotificacionAuditoriaService
{
    /**
     * Cada persona y canal se envía por separado: un fallo no detiene a los demás.
     *
     * @param  array<int, string>  $roles  auditor | responsable
     * @return array<int, array{nombre: string, correo: ?string, rol: string, estado: string}>  estado: enviado | error | sin_correo
     */
    public function enviar(AuditoriaProceso $proceso, array $roles = ['auditor', 'responsable']): array
    {
        $proceso->load(['auditoria', 'area', 'auditor', 'responsable', 'normas']);
        $resultados = [];

        foreach ($roles as $rol) {
            $usuario = $proceso->{$rol};

            if (!$usuario || ($rol === 'responsable' && $proceso->responsable_id === $proceso->auditor_id)) {
                continue;
            }

            $notificacion = new AuditorAsignado($proceso, $rol);
            $notificacion->id = (string) Str::uuid();

            try {
                $usuario->notifyNow($notificacion, ['database']);
            } catch (\Throwable $e) {
                report($e);
            }

            $estado = 'sin_correo';
            if (filled($usuario->email)) {
                try {
                    $usuario->notifyNow($notificacion, ['mail']);
                    $estado = 'enviado';
                } catch (\Throwable $e) {
                    report($e);
                    $estado = 'error';
                }
            }

            if ($registro = DatabaseNotification::find($notificacion->id)) {
                $registro->update(['data' => array_merge($registro->data, [
                    'correo' => ['estado' => $estado, 'destino' => $usuario->email, 'fecha' => now()->toIso8601String()],
                ])]);
            }

            $resultados[] = ['nombre' => $usuario->name, 'correo' => $usuario->email, 'rol' => $rol, 'estado' => $estado];
        }

        return $resultados;
    }

    /** Último estado del correo por "proceso-rol-usuario" en una auditoría. */
    public function estados(int $auditoriaId): Collection
    {
        return DatabaseNotification::where('type', AuditorAsignado::class)
            ->where('data->auditoria_id', $auditoriaId)
            ->oldest()
            ->get(['id', 'notifiable_id', 'data', 'created_at'])
            ->filter(fn ($n) => isset($n->data['correo']))
            ->mapWithKeys(fn ($n) => [
                "{$n->data['auditoria_proceso_id']}-{$n->data['rol']}-{$n->notifiable_id}" => $n->data['correo'],
            ]);
    }
}
