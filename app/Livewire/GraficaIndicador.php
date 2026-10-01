<?php

namespace App\Livewire;

use App\Models\IndicadorAnio;
use Livewire\Component;

class GraficaIndicador extends Component
{
    public IndicadorAnio $anio;

    public $labels = [];
    public $valores = [];
    public $metaBase = 0;

    public function mount(IndicadorAnio $anio)
    {
        $this->anio = $anio;
        $this->cargarDatos();
    }

    public function cargarDatos()
    {
        $this->anio->loadMissing('indicador.frecuencia');

        $periodos = match ($this->anio->indicador->frecuencia_id) {
            1 => [1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril', 5 => 'Mayo', 6 => 'Junio',
                  7 => 'Julio', 8 => 'Agosto', 9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'],
            2 => [1 => '1er Trimestre', 2 => '2do Trimestre', 3 => '3er Trimestre', 4 => '4to Trimestre'],
            3 => [1 => '1er Semestre', 2 => '2do Semestre'],
            4 => [1 => 'Anual'],
            default => [],
        };

        $guardados = $this->anio->seguimientos()->pluck('valor', 'mes');
        $this->labels = array_values($periodos);
        $this->valores = array_map(
            fn($periodo) => isset($guardados[$periodo]) ? (float) $guardados[$periodo] : null,
            array_keys($periodos)
        );

        $this->metaBase = (float) ($this->anio->meta ?? 0);
    }

    public function render()
    {
        return view('livewire.grafica-indicador', [
            'frecuencia' => $this->anio->indicador->frecuencia->nombre,
        ]);
    }
}