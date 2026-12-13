<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Report extends Model
{
    /** Valor fijo de cada recarga mensual por cuadrilla. */
    public const VALOR_RECARGA = 10.50;

    protected $fillable = ['mes', 'total', 'fecha_registro'];

    public function detalles()
    {
        return $this->hasMany(ReporteRecargaDetalle::class, 'reporte_id');
    }

    public function cuadrillas()
    {
        return $this->belongsToMany(Cuadrilla::class, 'reporte_recarga_detalles', 'reporte_id', 'cuadrilla_id')
            ->withPivot('valor_recarga', 'observacion')
            ->withTimestamps();
    }

    public static function calcularTotal(int $cantidadCuadrillas): float
    {
        return round($cantidadCuadrillas * self::VALOR_RECARGA, 2);
    }

    /**
     * El mes del reporte se toma de created_at: fecha_registro se reescribe en cada
     * edición y no sirve para saber a qué mes pertenece.
     */
    public function esDelMesActual(): bool
    {
        return (bool) $this->created_at?->isSameMonth(now());
    }

    /** Admin edita cualquier reporte; el resto, solo el del mes calendario en curso. */
    public function puedeEditar(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        return $user->hasRole('Admin') || $this->esDelMesActual();
    }
}
