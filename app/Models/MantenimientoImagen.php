<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MantenimientoImagen extends Model
{
    protected $fillable = [
        'mantenimiento_id',
        'ruta',
    ];

    public function mantenimiento()
    {
        return $this->belongsTo(Mantenimientos::class);
    }
}
