<?php

namespace App\Services;

use App\Models\Cuadrilla;
use Illuminate\Support\Facades\DB;

class CuadrillaService
{
    public const MOTIVO_SALIDA_DEFAULT = 'Desasignación desde edición de cuadrilla';

    /**
     * Crea o actualiza una cuadrilla y concilia sus integrantes activos
     * conservando el historial de cuadrilla_user (nunca borra filas).
     *
     * @param  array{cua_nombre:string,cua_empresa:int,cua_ciudad:int}  $datos
     * @param  array<int>  $userIds  Integrantes activos deseados
     * @return array{cuadrilla: Cuadrilla, agregados: int, retirados: int, omitidos: array<string>}
     */
    public function guardar(?Cuadrilla $cuadrilla, array $datos, array $userIds, ?string $motivoSalida = null): array
    {
        return DB::transaction(function () use ($cuadrilla, $datos, $userIds, $motivoSalida) {
            $datos['grupo_id'] = Cuadrilla::GRUPO_POR_CIUDAD[(int) $datos['cua_ciudad']] ?? null;

            if ($cuadrilla) {
                $cuadrilla->update($datos);
            } else {
                $cuadrilla = Cuadrilla::create($datos);
            }

            $deseados = array_values(array_unique(array_map('intval', $userIds)));
            $activos = DB::table('cuadrilla_user')
                ->where('cuadrilla_id', $cuadrilla->id)
                ->whereNull('fecha_fin')
                ->pluck('user_id')
                ->map(fn($id) => (int) $id)
                ->all();

            // 1. Cerrar asignaciones de los que salen (se conserva el registro).
            $salen = array_diff($activos, $deseados);
            $retirados = 0;
            if ($salen) {
                $retirados = DB::table('cuadrilla_user')
                    ->where('cuadrilla_id', $cuadrilla->id)
                    ->whereIn('user_id', $salen)
                    ->whereNull('fecha_fin')
                    ->update([
                        'fecha_fin' => now(),
                        'motivo_salida' => trim((string) $motivoSalida) ?: self::MOTIVO_SALIDA_DEFAULT,
                        'updated_at' => now(),
                    ]);
            }

            // 2. Agregar a los nuevos, siempre que no estén activos en otra cuadrilla.
            $entran = array_diff($deseados, $activos);
            $omitidos = [];
            if ($entran) {
                $ocupados = DB::table('cuadrilla_user')
                    ->join('users', 'users.id', '=', 'cuadrilla_user.user_id')
                    ->whereIn('cuadrilla_user.user_id', $entran)
                    ->whereNull('cuadrilla_user.fecha_fin')
                    ->pluck('users.name', 'users.id')
                    ->all();

                $omitidos = array_values($ocupados);
                $entran = array_diff($entran, array_keys($ocupados));

                if ($entran) {
                    $cuadrilla->users()->attach(
                        collect($entran)->mapWithKeys(fn($id) => [$id => ['fecha_inicio' => now()]])->all()
                    );
                }
            }

            return [
                'cuadrilla' => $cuadrilla,
                'agregados' => count($entran),
                'retirados' => $retirados,
                'omitidos' => $omitidos,
            ];
        });
    }
}
