<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InformeNoConformidad extends Model
{
    protected $table = 'informe_no_conformidades';

    /** Tipos de hallazgo: etiqueta y color de UI. */
    public const TIPOS = [
        'NC' => ['label' => 'No conformidad',        'color' => 'rose'],
        'O'  => ['label' => 'Observación',           'color' => 'amber'],
        'OM' => ['label' => 'Oportunidad de mejora', 'color' => 'emerald'],
    ];

    protected $fillable = [
        'informe_auditoria_id',
        'norma_iso_id',
        'descripcion',
        'evidencia',
        'tipo',
    ];

    public function informe(): BelongsTo
    {
        return $this->belongsTo(InformeAuditoria::class, 'informe_auditoria_id');
    }

    public function norma(): BelongsTo
    {
        return $this->belongsTo(NormaISO::class, 'norma_iso_id');
    }

    public function getTipoLabelAttribute(): string
    {
        return self::TIPOS[$this->tipo]['label'] ?? 'Hallazgo';
    }
}
