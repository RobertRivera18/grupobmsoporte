<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Ubicacion extends Model
{
    protected $table = 'ubicaciones';
    protected $fillable = ['nombre'];

    public const CACHE_QUITO_ID = 'ubicaciones.quito_id';

    /** Id de la bodega Quito (cacheado un día). */
    public static function quitoId(): ?int
    {
        return Cache::remember(self::CACHE_QUITO_ID, now()->addDay(),
            fn () => static::where('nombre', 'Quito')->value('id'));
    }

    /** El rol operador2 solo trabaja con la bodega de Quito. */
    public static function restringidaAQuito(?User $user = null): bool
    {
        return (bool) ($user ?? auth()->user())?->hasRole('operador2');
    }

    /** Bodegas a las que el usuario tiene acceso. */
    public function scopeVisiblesPara(Builder $query, ?User $user = null): Builder
    {
        return $query->when(static::restringidaAQuito($user),
            fn (Builder $q) => $q->whereKey(static::quitoId() ?? 0));
    }


    public function inventarios()
    {
        return $this->hasMany(InventarioIndumentaria::class);
    }

    public function inventariosUsados()
    {
        return $this->hasMany(InventarioIndumentariaUsada::class);
    }

    public function entregasIndumentaria()
    {
        return $this->hasMany(EntregaIndumentaria::class);
    }
    
    public function devoluciones()
    {
        return $this->hasMany(
            DevolucionIndumentaria::class,
            'ubicacion_id'
        );
    }
}
