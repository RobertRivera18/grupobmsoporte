<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class SolicitudDesvinculacion extends Model
{
    public const ETAPA_TTHH = 'tthh';
    public const ETAPA_SISTEMAS = 'sistemas';
    public const ETAPA_COMPLETADO = 'completado';

    /** Variantes históricas guardadas en BD que también significan "completado". */
    public const ETAPAS_COMPLETADAS = [
        self::ETAPA_COMPLETADO,
        'completado por Sistemas',
        'completada Por Sistemas',
    ];

    /** Destinos de un equipo al cerrar la desvinculación: clave => [etiqueta, icono, colores]. */
    public const DESTINOS = [
        'entregado' => ['Devuelto a bodega', 'fa-circle-check', 'bg-emerald-50 text-emerald-700 ring-emerald-200'],
        'faltante' => ['No devuelve', 'fa-circle-exclamation', 'bg-rose-50 text-rose-700 ring-rose-200'],
    ];

    protected $table = 'solicitudes_desvinculacion';

    protected $fillable = [
        'user_id',
        'cuadrilla_id',
        'devolver_credencial',
        'devolver_uniforme',
        'observaciones',
        'etapa',
        'comprobante',
    ];

    protected $casts = [
        'devolver_credencial' => 'boolean',
        'devolver_uniforme' => 'boolean',
    ];

    protected static function booted(): void
    {
        // El comprobante vive en el disco público: se elimina junto con la solicitud
        static::deleting(function (self $solicitud) {
            $solicitud->equiposDetalle()->delete();
            $solicitud->descuentos()->delete();

            if ($solicitud->comprobante) {
                Storage::disk('public')->delete($solicitud->comprobante);
            }
        });
    }

    /* ---------------- Relaciones ---------------- */

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function cuadrilla(): BelongsTo
    {
        return $this->belongsTo(Cuadrilla::class, 'cuadrilla_id');
    }

    public function equiposDetalle(): HasMany
    {
        return $this->hasMany(SolicitudDesvinculacionEquipo::class, 'solicitud_desvinculacion_id');
    }

    public function descuentos(): HasMany
    {
        return $this->hasMany(SolicitudDesvinculacionDescuento::class, 'solicitud_id');
    }

    /* ---------------- Scopes ---------------- */

    public function scopeCompletadas(Builder $query): Builder
    {
        return $query->whereIn('etapa', self::ETAPAS_COMPLETADAS);
    }

    public function scopeEnProceso(Builder $query): Builder
    {
        return $query->where(fn($q) => $q->whereNull('etapa')->orWhereNotIn('etapa', self::ETAPAS_COMPLETADAS));
    }

    /** Solicitudes abiertas de un colaborador (evita duplicados). */
    public function scopeAbiertasDe(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId)->enProceso();
    }

    /* ---------------- Estado ---------------- */

    public function getCompletadaAttribute(): bool
    {
        return in_array($this->etapa, self::ETAPAS_COMPLETADAS, true);
    }

    /** [etiqueta, icono, colores] de la etapa actual. */
    public function getEtapaInfoAttribute(): array
    {
        return match (true) {
            $this->completada => ['Completada', 'fa-circle-check', 'bg-emerald-50 text-emerald-700 ring-emerald-200'],
            $this->etapa === self::ETAPA_SISTEMAS => ['Pendiente Sistemas', 'fa-laptop-code', 'bg-sky-50 text-sky-700 ring-sky-200'],
            default => ['Talento Humano', 'fa-id-card', 'bg-amber-50 text-amber-700 ring-amber-200'],
        };
    }

    /* ---------------- Equipos ---------------- */

    /** Equipos que hoy tiene el colaborador, propios o de su cuadrilla, sin duplicados. */
    public function equiposPendientes(): Collection
    {
        $this->loadMissing(['user.equipos', 'cuadrilla.equiposActivos']);

        return ($this->cuadrilla?->equiposActivos ?? collect())
            ->concat($this->user?->equipos ?? collect())
            ->unique('id')
            ->values();
    }

    /**
     * Equipos a mostrar: si Sistemas ya registró la disposición se usa esa foto
     * (el equipo puede haberse reasignado después); si no, los actuales.
     */
    public function equiposParaMostrar(): Collection
    {
        $this->loadMissing('equiposDetalle.equipo');

        if ($this->equiposDetalle->isEmpty()) {
            return $this->equiposPendientes();
        }

        return $this->equiposDetalle
            ->filter(fn($detalle) => $detalle->equipo)
            ->map(function ($detalle) {
                $equipo = clone $detalle->equipo;
                $equipo->destino = $detalle->destino;
                $equipo->observacion_destino = $detalle->observaciones;

                return $equipo;
            })
            ->values();
    }

    public static function iniciales(?string $nombre): string
    {
        return collect(preg_split('/\s+/', trim((string) $nombre)))
            ->filter()->take(2)
            ->map(fn($p) => mb_strtoupper(mb_substr($p, 0, 1)))
            ->implode('') ?: '?';
    }
}
