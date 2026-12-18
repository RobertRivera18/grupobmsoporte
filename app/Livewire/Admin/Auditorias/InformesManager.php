<?php

namespace App\Livewire\Admin\Auditorias;

use App\Models\AuditoriaProceso;
use App\Models\InformeAuditoria;
use App\Models\InformeNoConformidad;
use App\Models\NormaISO;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Informe de auditoría de un proceso: resumen, descripción (HTML de Quill) y hallazgos.
 */
class InformesManager extends Component
{
    #[Locked] public int $procesoId;

    public string $resumen = '';
    public string $descripcion = '';
    /** @var array<int, array{uid: string, norma_iso_id: string, tipo: string, descripcion: string, evidencia: string}> */
    public array $hallazgos = [];

    public function mount(AuditoriaProceso $proceso): void
    {
        $this->authorize('view', $proceso);
        $this->procesoId = $proceso->id;

        if ($informe = $proceso->informe()->with('noConformidades')->first()) {
            $this->resumen = (string) $informe->resumen;
            $this->descripcion = (string) $informe->descripcion;
            $this->hallazgos = $informe->noConformidades
                ->map(fn ($nc) => $this->filaHallazgo([
                    'norma_iso_id' => (string) $nc->norma_iso_id,
                    'tipo'         => $nc->tipo,
                    'descripcion'  => (string) $nc->descripcion,
                    'evidencia'    => (string) $nc->evidencia,
                ]))
                ->all();
        }
    }

    #[Computed]
    public function proceso(): AuditoriaProceso
    {
        return AuditoriaProceso::with(['auditoria', 'normas:id,codigo,descripcion'])->findOrFail($this->procesoId);
    }

    #[Computed]
    public function informe(): ?InformeAuditoria
    {
        return $this->proceso->informe()->first();
    }

    /** Solo se edita si el usuario puede y la auditoría no está cerrada. */
    #[Computed]
    public function editable(): bool
    {
        return auth()->user()->can('update', $this->proceso) && $this->proceso->auditoria?->estado !== 'cerrada';
    }

    /** Requisitos del proceso + los ya usados en hallazgos (por si se quitaron del proceso). */
    #[Computed]
    public function requisitos(): Collection
    {
        $usados = collect($this->hallazgos)->pluck('norma_iso_id')->filter()->map(fn ($id) => (int) $id);
        $faltantes = $usados->diff($this->proceso->normas->pluck('id'));

        return $this->proceso->normas
            ->concat($faltantes->isEmpty() ? [] : NormaISO::whereIn('id', $faltantes)->get(['id', 'codigo', 'descripcion']))
            ->sortBy('id')
            ->values();
    }

    #[Computed]
    public function conteo(): array
    {
        return collect($this->hallazgos)->countBy('tipo')->all();
    }

    /* ---------------------------------------------------------------------
     | Hallazgos
     * ------------------------------------------------------------------- */

    public function agregarHallazgo(string $tipo = 'NC'): void
    {
        $this->asegurarEditable();
        $this->hallazgos[] = $this->filaHallazgo(['tipo' => array_key_exists($tipo, InformeNoConformidad::TIPOS) ? $tipo : 'NC']);
        $this->dispatch('hallazgo-agregado', uid: end($this->hallazgos)['uid']);
    }

    public function eliminarHallazgo(string $uid): void
    {
        $this->asegurarEditable();
        $this->hallazgos = array_values(array_filter($this->hallazgos, fn ($h) => $h['uid'] !== $uid));
        $this->resetValidation();
    }

    /* ---------------------------------------------------------------------
     | Guardar
     * ------------------------------------------------------------------- */

    public function guardar(): void
    {
        $this->asegurarEditable();

        // Filas completamente vacías se descartan sin error.
        $this->hallazgos = array_values(array_filter(
            $this->hallazgos,
            fn ($h) => filled($h['descripcion']) || filled($h['evidencia']) || filled($h['norma_iso_id'])
        ));

        $this->validate([
            'resumen'                   => 'required|string|max:500',
            'descripcion'               => ['required', 'string', function ($attr, $value, $fail) {
                if (trim(strip_tags($value)) === '') {
                    $fail('La descripción general es obligatoria.');
                }
            }],
            'hallazgos'                 => 'array',
            'hallazgos.*.tipo'          => ['required', Rule::in(array_keys(InformeNoConformidad::TIPOS))],
            'hallazgos.*.norma_iso_id'  => 'required|exists:normas_iso,id',
            'hallazgos.*.descripcion'   => 'required|string',
            'hallazgos.*.evidencia'     => 'nullable|string',
        ], [
            'hallazgos.*.norma_iso_id.required' => 'Seleccione el requisito ISO.',
            'hallazgos.*.descripcion.required'  => 'Describa el hallazgo.',
        ], [
            'resumen'     => 'resumen',
            'descripcion' => 'descripción general',
        ]);

        $creado = false;

        DB::transaction(function () use (&$creado) {
            $informe = InformeAuditoria::updateOrCreate(
                ['auditoria_proceso_id' => $this->procesoId],
                ['resumen' => trim($this->resumen), 'descripcion' => $this->descripcion],
            );
            $creado = $informe->wasRecentlyCreated;

            $informe->noConformidades()->delete();
            $informe->noConformidades()->createMany(array_map(fn ($h) => [
                'norma_iso_id' => $h['norma_iso_id'],
                'tipo'         => $h['tipo'],
                'descripcion'  => trim($h['descripcion']),
                'evidencia'    => filled($h['evidencia']) ? trim($h['evidencia']) : null,
            ], $this->hallazgos));

            $informe->touch();
        });

        unset($this->informe);
        $this->dispatch('toast', icon: 'success', title: $creado ? 'Informe guardado.' : 'Informe actualizado.');
    }

    /* ---------------------------------------------------------------------
     | Helpers
     * ------------------------------------------------------------------- */

    private function filaHallazgo(array $datos = []): array
    {
        return array_merge([
            'uid'          => (string) Str::uuid(),
            'norma_iso_id' => '',
            'tipo'         => 'NC',
            'descripcion'  => '',
            'evidencia'    => '',
        ], $datos);
    }

    private function asegurarEditable(): void
    {
        $this->authorize('update', $this->proceso);
        abort_unless($this->editable, 403, 'La auditoría está cerrada.');
    }

    public function render()
    {
        return view('livewire.admin.auditorias.informes-manager');
    }
}
