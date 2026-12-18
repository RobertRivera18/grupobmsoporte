<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Auditoria extends Model
{
    /** Estados válidos (enum de la tabla) con su etiqueta y color de UI. */
    public const ESTADOS = [
        'planificada' => ['label' => 'Planificada', 'color' => 'violet', 'icon' => 'fa-calendar-check'],
        'en_proceso'  => ['label' => 'En proceso',  'color' => 'amber',  'icon' => 'fa-spinner'],
        'cerrada'     => ['label' => 'Cerrada',     'color' => 'emerald', 'icon' => 'fa-lock'],
    ];

    protected $fillable = [
        'anio',
        'fecha_inicio',
        'fecha_fin',
        'estado',
    ];

    protected $attributes = [
        'estado' => 'planificada',
    ];

    protected function casts(): array
    {
        return [
            'anio'         => 'integer',
            'fecha_inicio' => 'date',
            'fecha_fin'    => 'date',
        ];
    }

    /** Borra los procesos vía Eloquent para que limpien sus informes (ver AuditoriaProceso). */
    protected static function booted(): void
    {
        static::deleting(fn (Auditoria $auditoria) => $auditoria->procesos()->get()->each->delete());
    }

    public function procesos(): HasMany
    {
        return $this->hasMany(AuditoriaProceso::class);
    }

    public function informes(): HasManyThrough
    {
        return $this->hasManyThrough(InformeAuditoria::class, AuditoriaProceso::class, 'auditoria_id', 'auditoria_proceso_id');
    }

    public function getEstadoLabelAttribute(): string
    {
        return self::ESTADOS[$this->estado]['label'] ?? ucfirst(str_replace('_', ' ', (string) $this->estado));
    }

    public function getEstadoColorAttribute(): string
    {
        return self::ESTADOS[$this->estado]['color'] ?? 'gray';
    }

    public function getPeriodoAttribute(): string
    {
        $inicio = $this->fecha_inicio?->format('d/m/Y') ?? '—';

        return $this->fecha_fin && !$this->fecha_fin->equalTo($this->fecha_inicio)
            ? "{$inicio} – {$this->fecha_fin->format('d/m/Y')}"
            : $inicio;
    }
}
