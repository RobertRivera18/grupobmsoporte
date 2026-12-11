<?php

namespace App\Models;

use App\Models\Concerns\InvalidaTableroIndicadores;
use Illuminate\Database\Eloquent\Model;

class Seguimiento extends Model
{
    use InvalidaTableroIndicadores;

    protected $fillable = [
        'indicador_anio_id',
        'mes',
        'valor',
    ];

    public function anio()
    {
        return $this->belongsTo(IndicadorAnio::class, 'indicador_anio_id');
    }
}
