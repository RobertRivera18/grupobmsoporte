<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AuditoriaProceso extends Model
{
    protected $table = 'auditoria_proceso';

    protected $fillable = [
        'auditoria_id',
        'area_id',
        'auditor_id',
        'responsable_id',
    ];

    /**
     * En la BD informes_auditoria / informe_no_conformidades no tienen FK con
     * cascada, así que se limpian aquí para no dejar huérfanos.
     */
    protected static function booted(): void
    {
        static::deleting(function (AuditoriaProceso $proceso) {
            $ids = $proceso->informes()->pluck('id');
            InformeNoConformidad::whereIn('informe_auditoria_id', $ids)->delete();
            InformeAuditoria::whereIn('id', $ids)->delete();
        });
    }

    public function auditoria(): BelongsTo
    {
        return $this->belongsTo(Auditoria::class);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function normas(): BelongsToMany
    {
        return $this->belongsToMany(NormaISO::class, 'auditoria_norma', 'auditoria_proceso_id', 'norma_iso_id')
            ->withTimestamps();
    }

    public function auditor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'auditor_id');
    }

    public function responsable(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsable_id');
    }

    public function informes(): HasMany
    {
        return $this->hasMany(InformeAuditoria::class, 'auditoria_proceso_id');
    }

    /** Cada proceso tiene un único informe. */
    public function informe(): HasOne
    {
        return $this->hasOne(InformeAuditoria::class, 'auditoria_proceso_id')->latestOfMany();
    }
}
