<?php

namespace App\Livewire;

use App\Models\IndicadorAnio;
use App\Models\Seguimiento;
use App\Services\IndicadoresDashboardService as Tablero;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Captura de valores de un año: cada periodo se guarda al salir del campo,
 * se recalcula el resultado anual (promedio de periodos) y se avisa al padre y a la gráfica.
 */
class SeguimientoPorAnio extends Component
{
    #[Locked]
    public IndicadorAnio $anio;

    /** periodo => valor (texto tal como lo escribe el usuario) */
    public array $valores = [];

    public ?string $observacion = null;

    public function mount(IndicadorAnio $anio): void
    {
        $this->anio = $anio->loadMissing('indicador.frecuencia', 'indicador.area');

        $guardados = $anio->seguimientos()->orderBy('id')->pluck('valor', 'mes');
        foreach (array_keys($this->periodos) as $p) {
            $this->valores[$p] = isset($guardados[$p]) ? (string) $guardados[$p] : '';
        }

        $this->observacion = $anio->observacion;
    }

    /** @return array<int, array{label: string, mes: int}> */
    #[Computed]
    public function periodos(): array
    {
        return Tablero::periodos($this->anio->indicador->frecuencia?->nombre);
    }

    /** Guardado automático: wire:model.blur dispara este hook por cada periodo editado. */
    public function updatedValores($valor, $periodo): void
    {
        $this->guardarPeriodo((int) $periodo);
    }

    public function guardarPeriodo(int $periodo): void
    {
        Gate::authorize('crearIndicador', $this->anio->indicador->area);

        if (!isset($this->periodos[$periodo])) {
            return;
        }

        $crudo = trim((string) ($this->valores[$periodo] ?? ''));
        $numero = Tablero::numero($crudo);

        if ($crudo !== '' && $numero === null) {
            $this->addError("valores.{$periodo}", 'Ingrese un número válido.');
            return;
        }
        $this->resetErrorBag("valores.{$periodo}");

        if ($numero === null) {
            Seguimiento::where('indicador_anio_id', $this->anio->id)->where('mes', $periodo)->delete();
        } else {
            Seguimiento::updateOrCreate(
                ['indicador_anio_id' => $this->anio->id, 'mes' => $periodo],
                ['valor' => $numero],
            );
            $this->valores[$periodo] = (string) $numero;
        }

        $this->recalcularResultado();
        $this->dispatch('seguimiento-guardado', anioId: $this->anio->id, periodo: $periodo);
        $this->dispatch('resultadoActualizado');
    }

    public function saveObservacion(): void
    {
        Gate::authorize('crearIndicador', $this->anio->indicador->area);

        $this->validate(['observacion' => ['nullable', 'string', 'max:2000']]);
        $this->anio->update(['observacion' => $this->observacion ?: null]);

        $this->dispatch('toast', icon: 'success', title: 'Observación guardada.');
    }

    #[On('reviewGuardada')]
    public function actualizarUltimaRevision($anioId): void
    {
        if ((int) $anioId === $this->anio->id) {
            $this->anio->update(['ultima_revision' => now()]);
        }
    }

    /** Resultado anual = promedio de los periodos reportados. */
    private function recalcularResultado(): void
    {
        $numeros = array_filter(array_map([Tablero::class, 'numero'], $this->valores), fn ($v) => $v !== null);

        $this->anio->update([
            'resultado_obtenido' => $numeros ? round(array_sum($numeros) / count($numeros), 2) : null,
        ]);
    }

    public function render()
    {
        $indicador = $this->anio->indicador;
        $meta = Tablero::numero($this->anio->meta);
        $corte = Tablero::mesCorte((int) $this->anio->anio);

        $celdas = [];
        foreach ($this->periodos as $p => $info) {
            $valor = Tablero::numero($this->valores[$p] ?? null);
            $ratio = Tablero::ratioPorSentido($meta, $valor, $indicador->sentido);
            $celdas[$p] = $info + [
                'ratio' => $ratio,
                'estado' => $valor === null ? null : Tablero::estado($ratio),
                'vencido' => $info['mes'] <= $corte,
            ];
        }

        $esperados = collect($celdas)->where('vencido', true);
        $resultado = Tablero::numero($this->anio->resultado_obtenido);
        $ratioAnual = Tablero::ratioPorSentido($meta, $resultado, $indicador->sentido);

        return view('livewire.seguimiento-por-anio', [
            'celdas' => $celdas,
            'meta' => $meta,
            'resultado' => $resultado,
            'ratioAnual' => $ratioAnual,
            'estadoAnual' => Tablero::estado($ratioAnual),
            'reportados' => collect($celdas)->filter(fn ($c, $p) => Tablero::numero($this->valores[$p] ?? null) !== null)->count(),
            'esperados' => $esperados->count(),
            'faltantes' => $esperados->filter(fn ($c, $p) => Tablero::numero($this->valores[$p] ?? null) === null)->count(),
            'puedeEditar' => auth()->user()->can('crearIndicador', $indicador->area),
        ]);
    }
}
