<?php

namespace App\Livewire;

use App\Models\Indicador;
use App\Models\IndicadorAnio;
use App\Services\IndicadoresDashboardService as Tablero;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Historial anual de un indicador: pestañas por año, alta/edición de metas y,
 * solo para el año abierto, el componente de captura (SeguimientoPorAnio).
 */
class SeguimientoIndicadores extends Component
{
    #[Locked]
    public Indicador $indicador;

    #[Url(as: 'anio')]
    public $anioAbierto = null;

    // Modal de año (alta / edición)
    public bool $mostrarModal = false;
    #[Locked]
    public ?int $editandoAnioId = null;
    public $anio;
    public $meta;
    public $observacion_anio;

    public function mount(Indicador $indicador): void
    {
        $this->indicador = $indicador;
        $this->normalizarAnioAbierto();
    }

    /** El hijo avisa cuando cambia un valor o el resultado consolidado. */
    #[On('resultadoActualizado')]
    public function refrescarIndicador(): void
    {
        unset($this->anios);
    }

    #[Computed]
    public function anios()
    {
        return $this->indicador->anios()
            ->withCount(['seguimientos' => fn ($q) => $q->whereNotNull('valor')->where('valor', '!=', '')])
            ->orderByDesc('anio')
            ->get();
    }

    #[Computed]
    public function anioSeleccionado(): ?IndicadorAnio
    {
        return $this->anios->firstWhere('anio', (int) $this->anioAbierto);
    }

    public function abrirAnio(int $anio): void
    {
        $this->anioAbierto = $anio;
        $this->normalizarAnioAbierto();
    }

    /* ----------------------------- Modal ----------------------------- */

    public function nuevoAnio(): void
    {
        Gate::authorize('crearIndicador', $this->indicador->area);

        $existentes = $this->anios->pluck('anio')->all();
        $sugerido = (int) now()->year;
        while (in_array($sugerido, $existentes, true)) {
            $sugerido++;
        }

        $this->resetValidation();
        $this->editandoAnioId = null;
        $this->anio = $sugerido;
        // Por defecto se propone la meta del año más reciente.
        $this->meta = $this->anios->first()?->meta;
        $this->observacion_anio = null;
        $this->mostrarModal = true;
    }

    public function editarAnio(int $id): void
    {
        Gate::authorize('crearIndicador', $this->indicador->area);

        $registro = $this->indicador->anios()->find($id);
        if (!$registro) {
            return;
        }

        $this->resetValidation();
        $this->editandoAnioId = $registro->id;
        $this->anio = $registro->anio;
        $this->meta = $registro->meta;
        $this->observacion_anio = $registro->observacion;
        $this->mostrarModal = true;
    }

    public function guardarAnio(): void
    {
        Gate::authorize('crearIndicador', $this->indicador->area);

        $datos = $this->validate([
            'anio' => [
                'required', 'integer', 'between:2000,2100',
                Rule::unique('indicadores_anio', 'anio')
                    ->where('indicador_id', $this->indicador->id)
                    ->ignore($this->editandoAnioId),
            ],
            'meta' => ['required', 'numeric', 'between:-99999999,99999999'],
            'observacion_anio' => ['nullable', 'string', 'max:2000'],
        ], [
            'anio.unique' => 'Este indicador ya tiene registrado el año :input.',
        ], [
            'anio' => 'año',
            'observacion_anio' => 'observación',
        ]);

        $valores = [
            'anio' => (int) $datos['anio'],
            'meta' => $datos['meta'],
            'observacion' => $datos['observacion_anio'],
        ];

        if ($this->editandoAnioId) {
            $this->indicador->anios()->whereKey($this->editandoAnioId)->firstOrFail()->update($valores);
            $mensaje = "Año {$valores['anio']} actualizado.";
        } else {
            $this->indicador->anios()->create($valores);
            $mensaje = "Año {$valores['anio']} registrado.";
        }

        $this->mostrarModal = false;
        $this->anioAbierto = $valores['anio'];
        unset($this->anios, $this->anioSeleccionado);
        $this->toast('success', $mensaje);
    }

    public function eliminarAnio(int $id): void
    {
        Gate::authorize('gestionarIndicadores', $this->indicador->area);

        $registro = $this->indicador->anios()->find($id);
        if (!$registro) {
            return;
        }

        $registro->delete();
        unset($this->anios, $this->anioSeleccionado);
        $this->anioAbierto = null;
        $this->normalizarAnioAbierto();
        $this->toast('success', "Año {$registro->anio} eliminado con su seguimiento.");
    }

    public function cerrarModal(): void
    {
        $this->mostrarModal = false;
        $this->resetValidation();
    }

    /* ----------------------------- Helpers ----------------------------- */

    /** Año en curso si existe; si no, el más reciente. */
    private function normalizarAnioAbierto(): void
    {
        $anios = $this->anios->pluck('anio')->map(fn ($a) => (int) $a);

        if (!$anios->contains((int) $this->anioAbierto)) {
            $actual = (int) now()->year;
            $this->anioAbierto = $anios->contains($actual) ? $actual : $anios->first();
        } else {
            $this->anioAbierto = (int) $this->anioAbierto;
        }
    }

    private function toast(string $icon, string $title): void
    {
        $this->dispatch('toast', icon: $icon, title: $title);
    }

    public function render()
    {
        $this->indicador->loadMissing('frecuencia:id,nombre', 'area');

        $resumen = $this->anios->mapWithKeys(function (IndicadorAnio $a) {
            $ratio = Tablero::ratioPorSentido(
                Tablero::numero($a->meta),
                Tablero::numero($a->resultado_obtenido),
                $this->indicador->sentido,
            );

            return [$a->id => ['ratio' => $ratio, 'estado' => Tablero::estado($ratio)]];
        });

        return view('livewire.seguimiento-indicadores', [
            'resumen' => $resumen,
            'totalPeriodos' => count(Tablero::periodos($this->indicador->frecuencia?->nombre)),
            'puedeEditar' => auth()->user()->can('crearIndicador', $this->indicador->area),
            'puedeEliminar' => auth()->user()->can('gestionarIndicadores', $this->indicador->area),
        ]);
    }
}
