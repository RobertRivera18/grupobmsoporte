<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Vehiculo extends Model
{
    protected $table = 'vehiculos';

    protected $fillable = [
        'placa',
        'marca',
        'modelo',
        'color'
    ];

    public function incidentes(): HasMany
    {
        return $this->hasMany(Incidente::class, 'vehiculo_id');
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(MovimientoVehiculo::class, 'vehiculo_id');
    }

    /**
     * Obtiene únicamente el último movimiento del vehículo.
     */
    public function ultimoMovimiento(): HasOne
    {
        return $this->hasOne(MovimientoVehiculo::class, 'vehiculo_id')->latestOfMany();
    }

    public function inspecciones(): HasMany
    {
        return $this->hasMany(VehiculoInspeccion::class);
    }
}