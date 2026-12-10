<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Builder;

class Vehiculo extends Model
{
    protected $table = 'vehiculos';

    protected $fillable = [
        'placa',
        'marca',
        'modelo',
        'color',
        'fecha_matriculacion'
    ];

    protected $casts = [
        'fecha_matriculacion' => 'date',
    ];

    public function scopeProximosAMatricular(Builder $query, int $dias = 30): void
    {
        $query->whereNotNull('fecha_matriculacion')
            ->whereBetween('fecha_matriculacion', [Carbon::today(), Carbon::today()->addDays($dias)]);
    }

    public function scopeMatriculaVencida(Builder $query): void
    {
        $query->whereNotNull('fecha_matriculacion')
            ->where('fecha_matriculacion', '<', Carbon::today());
    }

    public function scopeMatriculaAlDia(Builder $query, int $dias = 30): void
    {
        $query->whereNotNull('fecha_matriculacion')
              ->where('fecha_matriculacion', '>', Carbon::today()->addDays($dias));
    }

    public function getEstadoMatriculaAttribute(): string
    {
        if (!$this->fecha_matriculacion) {
            return 'sin_registrar';
        }
        
        if ($this->fecha_matriculacion->isPast()) {
            return 'vencida';
        }

        if ($this->fecha_matriculacion->lte(Carbon::today()->addDays(30))) {
            return 'proxima';
        }

        return 'al_dia';
    }

    public function incidentes(): HasMany
    {
        return $this->hasMany(Incidente::class, 'vehiculo_id');
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(MovimientoVehiculo::class, 'vehiculo_id');
    }

    public function ultimoMovimiento(): HasOne
    {
        return $this->hasOne(MovimientoVehiculo::class, 'vehiculo_id')->latestOfMany();
    }

    public function inspecciones(): HasMany
    {
        return $this->hasMany(VehiculoInspeccion::class);
    }
}