<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InformeAuditoria extends Model
{
    protected $table = 'informes_auditoria';

    protected $fillable = [
        'auditoria_proceso_id',
        'resumen',
        'descripcion',
        'evidencia',
    ];

    public function auditoriaProceso(): BelongsTo
    {
        return $this->belongsTo(AuditoriaProceso::class, 'auditoria_proceso_id');
    }

    public function noConformidades(): HasMany
    {
        return $this->hasMany(InformeNoConformidad::class, 'informe_auditoria_id');
    }
}
