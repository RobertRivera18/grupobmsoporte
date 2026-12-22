<?php

namespace App\Services;

use App\Models\Auditoria;
use App\Models\AuditoriaProceso;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Prepara los procesos de auditoría como eventos de FullCalendar.
 */
class CalendarioAuditoriasService
{
    /** Tonos por color de estado (Auditoria::ESTADOS): fondo, texto y acento. */
    private const TONOS = [
        'violet'  => ['fondo' => '#ede9fe', 'texto' => '#5b21b6', 'acento' => '#8b5cf6'],
        'amber'   => ['fondo' => '#fef3c7', 'texto' => '#92400e', 'acento' => '#f59e0b'],
        'emerald' => ['fondo' => '#d1fae5', 'texto' => '#065f46', 'acento' => '#10b981'],
        'gray'    => ['fondo' => '#f3f4f6', 'texto' => '#374151', 'acento' => '#9ca3af'],
    ];

    /** @return array<string, array{label: string, fondo: string, texto: string, acento: string}> */
    public function estados(): array
    {
        return array_map(
            fn (array $cfg) => ['label' => $cfg['label']] + (self::TONOS[$cfg['color']] ?? self::TONOS['gray']),
            Auditoria::ESTADOS,
        );
    }

    public function eventos(User $usuario): Collection
    {
        return AuditoriaProceso::query()
            ->with([
                'auditoria:id,anio,fecha_inicio,fecha_fin,estado',
                'area:id,nombre',
                'auditor:id,name',
                'responsable:id,name',
                'normas:id,codigo,descripcion',
            ])
            ->withExists('informes as tiene_informe')
            ->whereHas('auditoria', fn ($q) => $q->whereNotNull('fecha_inicio'))
            ->get()
            ->map(fn (AuditoriaProceso $proceso) => $this->evento($proceso, $usuario))
            ->sortBy([['start', 'asc'], ['title', 'asc']])
            ->values();
    }

    private function evento(AuditoriaProceso $proceso, User $usuario): array
    {
        $auditoria = $proceso->auditoria;
        $tono = self::TONOS[$auditoria->estado_color] ?? self::TONOS['gray'];
        $area = $proceso->area?->nombre ?? 'Área eliminada';

        return [
            'id'              => (string) $proceso->id,
            'title'           => $area,
            'allDay'          => true,
            'start'           => $auditoria->fecha_inicio->format('Y-m-d'),
            // En FullCalendar el día final es exclusivo.
            'end'             => ($auditoria->fecha_fin ?? $auditoria->fecha_inicio)->copy()->addDay()->format('Y-m-d'),
            'backgroundColor' => $tono['fondo'],
            'borderColor'     => $tono['acento'],
            'textColor'       => $tono['texto'],
            'extendedProps'   => [
                'anio'          => $auditoria->anio,
                'area'          => $area,
                'auditorId'     => (string) $proceso->auditor_id,
                'auditor'       => $proceso->auditor?->name ?? '—',
                'responsable'   => $proceso->responsable?->name ?? '—',
                'mio'           => in_array($usuario->id, [$proceso->auditor_id, $proceso->responsable_id]),
                'normas'        => $proceso->normas->map->only(['codigo', 'descripcion'])->values()->all(),
                'estado'        => $auditoria->estado,
                'periodo'       => $auditoria->periodo,
                'tieneInforme'  => (bool) $proceso->tiene_informe,
                'urlAuditoria'  => $usuario->can('view', $auditoria) ? route('admin.auditorias.show', $auditoria) : null,
                'urlProceso'    => $usuario->can('view', $proceso) ? route('admin.auditorias.procesos.detalle', [$auditoria, $proceso]) : null,
            ],
        ];
    }
}
