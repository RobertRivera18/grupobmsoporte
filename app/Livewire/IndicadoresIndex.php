<?php

namespace App\Livewire;

use App\Models\Area;
use App\Models\FrecuenciaIndicador;
use App\Services\IndicadoresDashboardService as Tablero;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

class IndicadoresIndex extends Component
{
    public const SENTIDOS = [
        'ascendente'    => ['A mayor resultado, mejor', 'fa-arrow-trend-up', 'text-sky-600 bg-sky-50 ring-sky-600/20'],
        'descendente'   => ['A menor resultado, mejor', 'fa-arrow-trend-down', 'text-violet-600 bg-violet-50 ring-violet-600/20'],
        'mantenimiento' => ['El resultado debe igualar la meta', 'fa-bullseye', 'text-slate-600 bg-slate-50 ring-slate-500/20'],
    ];

    #[Locked]
    public Area $area;

    #[Locked]
    public ?int $editingIndicadorId = null;

    public bool $mostrarFormulario = false;

    public string $nombre = '';
    public ?string $forma_calculo = null;
    public string $sentido = 'ascendente';
    public $frecuencia_id = null;

    public function mount(Area $area): void
    {
        $this->area = $area;
    }

    protected function rules(): array
    {
        return [
            'nombre' => [
                'required', 'string', 'max:255',
                Rule::unique('indicadores', 'nombre')
                    ->where('area_id', $this->area->id)
                    ->ignore($this->editingIndicadorId),
            ],
            'forma_calculo' => ['nullable', 'string', 'max:5000'],
            'frecuencia_id' => ['required', Rule::exists('frecuencias_indicadores', 'id')],
            'sentido'       => ['required', Rule::in(array_keys(self::SENTIDOS))],
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'nombre' => 'nombre del indicador',
            'forma_calculo' => 'forma de cálculo',
            'frecuencia_id' => 'frecuencia',
        ];
    }

    protected function messages(): array
    {
        return ['nombre.unique' => 'Ya existe un indicador con ese nombre en esta área.'];
    }

    #[Computed]
    public function indicadores()
    {
        return $this->area->indicadores()
            ->with('frecuencia:id,nombre')
            ->orderBy('nombre')
            ->get();
    }

    #[Computed(persist: true, seconds: 3600)]
    public function frecuencias()
    {
        return FrecuenciaIndicador::orderBy('id')->get(['id', 'nombre']);
    }

    /** Estado del año en curso de cada indicador (meta, resultado, semáforo, reportes). */
    #[Computed]
    public function seguimiento(): array
    {
        return (new Tablero((int) now()->year, $this->area->id))->panel()['indicadores'];
    }

    public function crear(): void
    {
        Gate::authorize('crearIndicador', $this->area);

        $this->limpiarFormulario();
        $this->mostrarFormulario = true;
    }

    public function editIndicador(int $id): void
    {
        Gate::authorize('gestionarIndicadores', $this->area);

        $indicador = $this->area->indicadores()->find($id);

        if (!$indicador) {
            $this->toast('error', 'Indicador no encontrado.');
            return;
        }

        $this->resetValidation();
        $this->editingIndicadorId = $indicador->id;
        $this->nombre = $indicador->nombre;
        $this->forma_calculo = $indicador->forma_calculo;
        $this->sentido = $indicador->sentido ?: 'ascendente';
        $this->frecuencia_id = $indicador->frecuencia_id;
        $this->mostrarFormulario = true;
    }

    public function save(): void
    {
        $editando = $this->editingIndicadorId !== null;

        Gate::authorize($editando ? 'gestionarIndicadores' : 'crearIndicador', $this->area);

        $this->nombre = trim(preg_replace('/\s+/', ' ', $this->nombre));
        $datos = $this->validate();

        if ($editando) {
            $indicador = $this->area->indicadores()->find($this->editingIndicadorId);

            if (!$indicador) {
                $this->toast('error', 'El indicador ya no existe.');
                $this->cerrarFormulario();
                return;
            }

            $indicador->update($datos);
        } else {
            $this->area->indicadores()->create($datos + ['responsable_id' => auth()->id()]);
        }

        $this->cerrarFormulario();
        unset($this->indicadores, $this->seguimiento);
        $this->toast('success', $editando ? 'Indicador actualizado correctamente.' : 'Indicador creado correctamente.');
    }

    public function destroyIndicador(int $id): void
    {
        Gate::authorize('gestionarIndicadores', $this->area);

        $indicador = $this->area->indicadores()->find($id);

        if (!$indicador) {
            $this->toast('error', 'No se encontró el indicador.');
            return;
        }

        $indicador->delete();
        unset($this->indicadores, $this->seguimiento);
        $this->toast('success', "Indicador «{$indicador->nombre}» eliminado.");
    }

    public function cerrarFormulario(): void
    {
        $this->mostrarFormulario = false;
        $this->limpiarFormulario();
    }

    private function limpiarFormulario(): void
    {
        $this->reset(['editingIndicadorId', 'nombre', 'forma_calculo', 'sentido', 'frecuencia_id']);
        $this->resetValidation();
    }

    private function toast(string $icon, string $title): void
    {
        $this->dispatch('toast', icon: $icon, title: $title);
    }

    public function render()
    {
        return view('livewire.indicadores-index', [
            'anio' => (int) now()->year,
            'puedeCrear' => auth()->user()->can('crearIndicador', $this->area),
            'puedeGestionar' => auth()->user()->can('gestionarIndicadores', $this->area),
        ]);
    }
}
