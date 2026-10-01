<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MantenimientoDetalle extends Model
{
    protected $fillable = [
        'mantenimiento_id',
        'servicio_mantenimiento_id',
        'completado',
    ];
    public function mantenimiento()
    {
        return $this->belongsTo(Mantenimientos::class, 'mantenimiento_id');
    }
    public function servicio()
    {
        return $this->belongsTo(ServicioMantenimiento::class, 'servicio_mantenimiento_id');
    }
}
