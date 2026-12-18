<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Acta de entrega de credencial corporativa.
 */
class Actas extends Model
{
    public const EMPRESAS = ['Claro', 'CNEL'];

    public const TIPOS_SANGRE = ['O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-'];

    protected $fillable = [
        'user_id',
        'empresa',
        'tipo_sangre',
        'tipo_contrato_id',
        'fecha_entrega',
        'ruta_firma',
        'imagen_path',
    ];

    protected function casts(): array
    {
        return [
            'fecha_entrega' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function tipoContrato(): BelongsTo
    {
        return $this->belongsTo(TipoContrato::class, 'tipo_contrato_id');
    }

    public function getFirmadaAttribute(): bool
    {
        return filled($this->ruta_firma);
    }

    /** Filtra por nombre o cédula del colaborador. */
    public function scopeBuscar(Builder $query, ?string $termino): Builder
    {
        $termino = trim((string) $termino);

        return $query->when($termino !== '', fn (Builder $q) => $q->whereHas('user', fn (Builder $u) => $u
            ->where('name', 'like', "%{$termino}%")
            ->orWhere('cedula', 'like', "%{$termino}%")));
    }

    /** @param string $estado '' | firmada | pendiente */
    public function scopeEstado(Builder $query, ?string $estado): Builder
    {
        return match ($estado) {
            'firmada'   => $query->whereNotNull('ruta_firma'),
            'pendiente' => $query->whereNull('ruta_firma'),
            default     => $query,
        };
    }
}
