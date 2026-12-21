<?php

namespace App\Livewire;

use App\Models\Area;
use App\Models\Auditoria;
use App\Models\AuditoriaProceso;
use App\Models\NormaISO;
use App\Models\User;
use App\Services\NotificacionAuditoriaService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Procesos (área + auditor + responsable + requisitos ISO) de una auditoría.
 */
class CreateAuditoriaProceso extends Component
{
    #[Locked] public int $auditoriaId;

    public bool $formAbierto = false;
    #[Locked] public ?int $editandoId = null;

    public $area_id = '';
    public $auditor_id = '';
    public $responsable_id = '';
    public array $normas = [];

    public function mount(Auditoria $auditoria): void
    {
        $this->authorize('view', $auditoria);
        $this->auditoriaId = $auditoria->id;
    }

    #[Computed]
    public function auditoria(): Auditoria
    {
        return Auditoria::findOrFail($this->auditoriaId);
    }

    /* ---------------------------------------------------------------------
     | Catálogos
     * ------------------------------------------------------------------- */

    #[Computed]
    public function areas(): Collection
    {
        return Area::orderBy('nombre')->get(['id', 'nombre', 'responsable_id']);
    }

    #[Computed]
    public function auditores(): Collection
    {
        return User::role(['Admin', 'Auditor', 'LiderAuditorias'])->orderBy('name')->get(['id', 'name']);
    }

    #[Computed]
    public function responsables(): Collection
    {
        return User::orderBy('name')->get(['id', 'name']);
    }

    /** Requisitos ISO agrupados por capítulo (4, 5, 6…). */
    #[Computed]
    public function capitulos(): Collection
    {
        $normas = NormaISO::orderBy('id')->get(['id', 'codigo', 'descripcion']);

        return $normas
            ->groupBy(fn ($n) => strtok((string) $n->codigo, '.'))
            ->map(function (Collection $grupo, $cap) {
                $titulo = $grupo->firstWhere('codigo', (string) $cap);

                return [
                    'capitulo' => $cap,
                    'titulo'   => $titulo?->descripcion ?? "Capítulo {$cap}",
                    'normas'   => $grupo->values(),
                ];
            })
            ->values();
    }

    #[Computed]
    public function procesos(): Collection
    {
        return $this->auditoria->procesos()
            ->with(['area:id,nombre', 'auditor:id,name', 'responsable:id,name', 'normas:id,codigo,descripcion'])
            ->withExists('informes as tiene_informe')
            ->get()
            ->sortBy('area.nombre')
            ->values();
    }

    /** Estado del último correo, por "proceso-rol-usuario". */
    #[Computed]
    public function correos(): Collection
    {
        return app(NotificacionAuditoriaService::class)->estados($this->auditoriaId);
    }

    /** Áreas ya usadas en esta auditoría (para avisar en el selector). */
    #[Computed]
    public function areasUsadas(): array
    {
        return $this->procesos
            ->reject(fn ($p) => $p->id === $this->editandoId)
            ->pluck('area_id')
            ->all();
    }

    /* ---------------------------------------------------------------------
     | Formulario
     * ------------------------------------------------------------------- */

    public function nuevo(): void
    {
        $this->authorize('create', AuditoriaProceso::class);
        $this->limpiarFormulario();
        $this->formAbierto = true;
    }

    public function editar(int $id): void
    {
        $proceso = $this->buscarProceso($id);
        $this->authorize('create', AuditoriaProceso::class);

        $this->editandoId = $proceso->id;
        $this->area_id = (string) $proceso->area_id;
        $this->auditor_id = (string) $proceso->auditor_id;
        $this->responsable_id = (string) $proceso->responsable_id;
        $this->normas = $proceso->normas->pluck('id')->map(fn ($id) => (string) $id)->all();
        $this->resetValidation();
        $this->formAbierto = true;
    }

    public function cancelar(): void
    {
        $this->limpiarFormulario();
        $this->formAbierto = false;
    }

    /** Al elegir el área se propone su responsable. */
    public function updatedAreaId($value): void
    {
        $responsable = $this->areas->firstWhere('id', (int) $value)?->responsable_id;

        if ($responsable) {
            $this->responsable_id = (string) $responsable;
        }
    }

    protected function rules(): array
    {
        return [
            'area_id' => [
                'required',
                'exists:areas,id',
                Rule::unique('auditoria_proceso', 'area_id')
                    ->where('auditoria_id', $this->auditoriaId)
                    ->ignore($this->editandoId),
            ],
            'auditor_id'     => ['required', Rule::in($this->auditores->pluck('id')->all()), 'different:responsable_id'],
            'responsable_id' => 'required|exists:users,id',
            'normas'         => 'required|array|min:1',
            'normas.*'       => 'exists:normas_iso,id',
        ];
    }

    protected function messages(): array
    {
        return [
            'area_id.unique'       => 'Esta área ya tiene un proceso en esta auditoría.',
            'auditor_id.in'        => 'El usuario seleccionado no tiene rol de auditor.',
            'auditor_id.different' => 'El auditor no puede ser el responsable del área.',
            'normas.required'      => 'Seleccione al menos un requisito ISO.',
            'normas.min'           => 'Seleccione al menos un requisito ISO.',
        ];
    }

    protected function validationAttributes(): array
    {
        return ['area_id' => 'área', 'auditor_id' => 'auditor', 'responsable_id' => 'responsable'];
    }

    public function guardar(): void
    {
        $this->authorize('create', AuditoriaProceso::class);
        $this->validate();

        $anterior = $this->editandoId ? $this->buscarProceso($this->editandoId) : null;

        $proceso = DB::transaction(function () use ($anterior) {
            $datos = [
                'area_id'        => $this->area_id,
                'auditor_id'     => $this->auditor_id,
                'responsable_id' => $this->responsable_id,
            ];

            $proceso = $anterior
                ? tap($anterior)->update($datos)
                : AuditoriaProceso::create($datos + ['auditoria_id' => $this->auditoriaId]);

            $proceso->normas()->sync($this->normas);

            return $proceso;
        });

        // Solo se avisa a quien es nuevo; el responsable también se entera si cambia su auditor.
        $cambioAuditor = !$anterior || $anterior->wasChanged('auditor_id');
        $roles = array_keys(array_filter([
            'auditor'     => $cambioAuditor,
            'responsable' => $cambioAuditor || $anterior->wasChanged('responsable_id'),
        ]));

        $this->notificar($proceso, $roles, $anterior ? 'Proceso actualizado.' : 'Proceso creado.');
        $this->cancelar();
        unset($this->procesos, $this->areasUsadas);
    }

    /** Vuelve a avisar al auditor y al responsable actuales del proceso. */
    public function reenviar(int $id): void
    {
        $this->authorize('create', AuditoriaProceso::class);

        if ($this->auditoria->estado === 'cerrada') {
            $this->toast('warning', 'La auditoría está cerrada; no se envían avisos.');

            return;
        }

        $this->notificar($this->buscarProceso($id), ['auditor', 'responsable']);
    }

    public function eliminar(int $id): void
    {
        $proceso = $this->buscarProceso($id);
        $this->authorize('delete', $proceso);

        // auditoria_norma cae por FK; informes y hallazgos, por el evento del modelo.
        DB::transaction(fn () => $proceso->delete());

        if ($this->editandoId === $id) {
            $this->cancelar();
        }

        unset($this->procesos, $this->areasUsadas);
        $this->toast('success', 'Proceso eliminado.');
    }

    /* ---------------------------------------------------------------------
     | Helpers
     * ------------------------------------------------------------------- */

    private function buscarProceso(int $id): AuditoriaProceso
    {
        return AuditoriaProceso::where('auditoria_id', $this->auditoriaId)->findOrFail($id);
    }

    private function limpiarFormulario(): void
    {
        $this->reset(['editandoId', 'area_id', 'auditor_id', 'responsable_id', 'normas']);
        $this->resetValidation();
    }

    /** Envía los avisos y muestra una ventana con el resultado real de cada correo. */
    private function notificar(AuditoriaProceso $proceso, array $roles, string $prefijo = ''): void
    {
        $resultados = collect($roles ? app(NotificacionAuditoriaService::class)->enviar($proceso, $roles) : []);
        unset($this->correos);

        if ($resultados->isEmpty()) {
            $this->toast('success', $prefijo ?: 'No hay a quién notificar.');

            return;
        }

        $enviados = $resultados->where('estado', 'enviado')->count();

        $this->dispatch('resultado-correos',
            icon: $enviados === $resultados->count() ? 'success' : ($enviados ? 'warning' : 'error'),
            title: match (true) {
                $enviados === $resultados->count() => $enviados === 1 ? 'Correo enviado' : 'Correos enviados',
                $enviados > 0                      => 'Algunos correos no se enviaron',
                default                            => 'No se envió ningún correo',
            },
            html: view('livewire.partials.auditoria-resultado-correos', compact('resultados', 'prefijo'))->render(),
        );
    }

    private function toast(string $icon, string $title): void
    {
        $this->dispatch('toast', icon: $icon, title: $title);
    }

    public function render()
    {
        return view('livewire.create-auditoria-proceso');
    }
}
