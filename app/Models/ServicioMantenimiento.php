<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServicioMantenimiento extends Model
{
    protected $table = 'servicios_mantenimiento';
    protected $fillable = [
        'nombre',
        'area'
    ];
}
