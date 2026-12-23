<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalidaEquipo extends Model
{
    public const PENDIENTE = 'pendiente';
    public const APROBADO = 'aprobado';
    public const RECHAZADO = 'rechazado';
    public const ENTREGADO = 'entregado';
    public const DEVUELTO = 'devuelto';

    /** Estados que impiden abrir otra solicitud para el mismo equipo. */
    public const ACTIVOS = [self::PENDIENTE, self::APROBADO, self::ENTREGADO];

    /** Etiqueta, icono y colores de cada estado (coincide con el enum de la tabla). */
    public const ESTADOS = [
        self::PENDIENTE => ['Pendiente', 'fa-hourglass-half', 'bg-amber-50 text-amber-700 ring-amber-200'],
        self::APROBADO => ['Aprobada', 'fa-circle-check', 'bg-emerald-50 text-emerald-700 ring-emerald-200'],
        self::ENTREGADO => ['Fuera', 'fa-right-from-bracket', 'bg-sky-50 text-sky-700 ring-sky-200'],
        self::DEVUELTO => ['Devuelto', 'fa-rotate-left', 'bg-slate-100 text-slate-600 ring-slate-200'],
        self::RECHAZADO => ['Rechazada', 'fa-circle-xmark', 'bg-red-50 text-red-700 ring-red-200'],
    ];

    /** Transiciones permitidas: estado actual => estados destino. */
    private const TRANSICIONES = [
        self::PENDIENTE => [self::APROBADO, self::RECHAZADO],
        self::APROBADO => [self::ENTREGADO],
        self::ENTREGADO => [self::DEVUELTO],
    ];

    public const ROL_REVISOR = 'Admin';

    protected $table = 'salidas_equipos';

    protected $fillable = [
        'usuario_id',
        'equipo_id',
        'fecha_salida_solicitada',
        'fecha_retorno_estimada',
        'motivo',
        'estado',
        'aprobado_por',
        'fecha_aprobacion',
        'fecha_entrega',
        'fecha_devolucion',
        'motivo_rechazo',
    ];

    protected $attributes = [
        'estado' => self::PENDIENTE,
    ];

    protected function casts(): array
    {
        return [
            'fecha_salida_solicitada' => 'datetime',
            'fecha_retorno_estimada' => 'datetime',
            'fecha_aprobacion' => 'datetime',
            'fecha_entrega' => 'datetime',
            'fecha_devolucion' => 'datetime',
        ];
    }

    /* ---------------- Relaciones ---------------- */

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function equipo(): BelongsTo
    {
        return $this->belongsTo(Equipos::class, 'equipo_id');
    }

    public function aprobador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'aprobado_por');
    }

    /* ---------------- Scopes ---------------- */

    public function scopeActivas(Builder $query): Builder
    {
        return $query->whereIn('estado', self::ACTIVOS);
    }

    /** Los revisores ven todo; el resto solo sus solicitudes. */
    public function scopeVisiblesPara(Builder $query, User $user): Builder
    {
        return self::esRevisor($user) ? $query : $query->where('usuario_id', $user->id);
    }

    /* ---------------- Reglas de negocio ---------------- */

    public static function esRevisor(?User $user): bool
    {
        return (bool) $user?->hasRole(self::ROL_REVISOR);
    }

    public function puedeVer(User $user): bool
    {
        return (int) $this->usuario_id === (int) $user->id || self::esRevisor($user);
    }

    public function puedePasarA(string $estado): bool
    {
        return in_array($estado, self::TRANSICIONES[$this->estado] ?? [], true);
    }

    /** Aprobada por un revisor, aunque el equipo ya haya salido o vuelto. */
    public function getAutorizadaAttribute(): bool
    {
        return in_array($this->estado, [self::APROBADO, self::ENTREGADO, self::DEVUELTO], true);
    }

    /** Permiso permanente: se guarda sin fecha de retorno. */
    public function getIndefinidaAttribute(): bool
    {
        return $this->fecha_retorno_estimada === null;
    }

    /** Retorno estimado vencido y el equipo sigue fuera. */
    public function getVencidaAttribute(): bool
    {
        return $this->estado === self::ENTREGADO
            && $this->fecha_retorno_estimada
            && $this->fecha_retorno_estimada->endOfDay()->isPast();
    }

    public function getEtiquetaEstadoAttribute(): string
    {
        return self::ESTADOS[$this->estado][0] ?? ucfirst((string) $this->estado);
    }
}
