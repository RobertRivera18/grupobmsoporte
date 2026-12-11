<?php

namespace App\Livewire;

use App\Models\IndicadorAnio;
use App\Services\IndicadoresDashboardService as Tablero;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Gráfica del año: valores por periodo coloreados según cumplimiento, meta y promedio.
 * Se actualiza en sitio cuando SeguimientoPorAnio guarda un periodo (sin re-montarse).
 */
class GraficaIndicador extends Component
{
    #[Locked]
    public IndicadorAnio $anio;

    public function mount(IndicadorAnio $anio): void
    {
        $this->anio = $anio;
    }

    #[On('seguimiento-guardado')]
    public function refrescar($anioId): void
    {
        if ((int) $anioId !== $this->anio->id) {
            $this->skipRender();
            return;
        }

        $this->anio->refresh();
        $this->dispatch("grafica-indicador-{$this->anio->id}", datos: $this->datos());
    }

    private function datos(): array
    {
        $this->anio->loadMissing('indicador.frecuencia');

        $indicador = $this->anio->indicador;
        $periodos = Tablero::periodos($indicador->frecuencia?->nombre);
        $meta = Tablero::numero($this->anio->meta);
        $guardados = $this->anio->seguimientos()->orderBy('id')->pluck('valor', 'mes');

        $valores = [];
        $estados = [];
        foreach (array_keys($periodos) as $p) {
            $v = Tablero::numero($guardados[$p] ?? null);
            $valores[] = $v;
            $estados[] = $v === null ? null : Tablero::estado(Tablero::ratioPorSentido($meta, $v, $indicador->sentido));
        }

        $reportados = array_filter($valores, fn ($v) => $v !== null);

        return [
            'labels' => array_values(array_column($periodos, 'label')),
            'valores' => $valores,
            'estados' => $estados,
            'meta' => $meta,
            'promedio' => $reportados ? round(array_sum($reportados) / count($reportados), 2) : null,
            'sentido' => $indicador->sentido ?: 'ascendente',
        ];
    }

    public function render()
    {
        return view('livewire.grafica-indicador', [
            'datos' => $this->datos(),
        ]);
    }
}
