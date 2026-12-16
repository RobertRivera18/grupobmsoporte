<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class DevolucionIndumentaria extends Model
{
    protected $table = 'devoluciones_indumentaria';

    protected $fillable = [
        'user_id',
        'ubicacion_id',
        'fecha_devolucion',
        'observacion',
        'es_historica',
    ];

    protected $casts = [
        'fecha_devolucion' => 'date',
        'es_historica'     => 'boolean',
    ];

    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function ubicacion()
    {
        return $this->belongsTo(Ubicacion::class, 'ubicacion_id');
    }

    public function detalles()
    {
        return $this->hasMany(DevolucionDetalleIndumentaria::class, 'devolucion_id');
    }

    /** Restringe a las bodegas visibles del usuario (operador2 → Quito). */
    public function scopeVisiblesPara(Builder $query, ?User $user = null): Builder
    {
        return $query->when(Ubicacion::restringidaAQuito($user),
            fn (Builder $q) => $q->where('ubicacion_id', Ubicacion::quitoId() ?? 0));
    }
}
