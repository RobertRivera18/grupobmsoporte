<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Mantenimientos extends Model
{
    use HasFactory;

    protected $fillable = [
        'equipo_id',
        'tipo_mantenimiento',
        'prioridad',
        'observaciones',
    ];

    public function equipo(): BelongsTo
    {
        return $this->belongsTo(Equipos::class);
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(MantenimientoDetalle::class, 'mantenimiento_id');
    }

    public function imagenes()
    {
        return $this->hasMany(MantenimientoImagen::class);
    }
}
