<?php

namespace App\Livewire;

use App\Services\IndicadoresDashboardService as Tablero;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('Resumen Ejecutivo de Indicadores')]
class ExecutiveDashboard extends Component
{
    private const FILTROS = ['selectedAnio', 'selectedArea', 'selectedFrecuencia'];

    #[Url(as: 'anio')]
    public $selectedAnio = null;

    #[Url(as: 'area', except: 'todas')]
    public $selectedArea = 'todas';

    #[Url(as: 'frecuencia', except: 'todas')]
    public $selectedFrecuencia = 'todas';

    #[Url(as: 'indicador')]
    public $selectedIndicadorId = null;

    public const SENTIDOS_DESCENDENTES = Tablero::SENTIDOS_DESCENDENTES;

    public function mount(): void
    {
        $this->normalizarFiltros();
        $this->reconciliarIndicador();
    }

    public function updated(string $propiedad): void
    {
        if (in_array($propiedad, self::FILTROS, true)) {
            $this->normalizarFiltros();
            unset($this->panel);
            $this->reconciliarIndicador();
        }
    }

    public function selectIndicador($id): void
    {
        if (isset($this->panel['indicadores'][(int) $id])) {
            $this->selectedIndicadorId = (int) $id;
        }
    }

    public function resetFiltros(): void
    {
        $this->selectedArea = 'todas';
        $this->selectedFrecuencia = 'todas';
        $this->selectedAnio = $this->anioPorDefecto();
        unset($this->panel);
        $this->reconciliarIndicador();
    }

    public function refrescar(): void
    {
        Tablero::flush();
        unset($this->panel);
        $this->reconciliarIndicador();
    }

    public static function esDescendente(?string $sentido): bool
    {
        return Tablero::esDescendente($sentido);
    }

    public static function flushDashboardCache(?int $anio = null): void
    {
        Tablero::flush();
    }

    #[Computed]
    public function anios(): array
    {
        $anios = Tablero::aniosDisponibles();

        return $anios ?: [(int) now()->year];
    }

    #[Computed]
    public function panel(): array
    {
        return (new Tablero(
            (int) $this->selectedAnio,
            $this->selectedArea === 'todas' ? null : (int) $this->selectedArea,
            $this->selectedFrecuencia === 'todas' ? null : (int) $this->selectedFrecuencia,
        ))->panel();
    }

    private function anioPorDefecto(): int
    {
        $actual = (int) now()->year;
        $anios = $this->anios;

        // El año en curso si tiene datos; si no, el más reciente que no sea futuro.
        if (in_array($actual, $anios, true)) {
            return $actual;
        }

        return collect($anios)->first(fn ($a) => $a <= $actual) ?? $anios[0];
    }

    private function normalizarFiltros(): void
    {
        $this->selectedAnio = in_array((int) $this->selectedAnio, $this->anios, true)
            ? (int) $this->selectedAnio
            : $this->anioPorDefecto();

        $catalogos = Tablero::catalogos();

        if (!collect($catalogos['areas'])->contains('id', (int) $this->selectedArea)) {
            $this->selectedArea = 'todas';
        }
        if (!collect($catalogos['frecuencias'])->contains('id', (int) $this->selectedFrecuencia)) {
            $this->selectedFrecuencia = 'todas';
        }
    }

    private function reconciliarIndicador(): void
    {
        $indicadores = $this->panel['indicadores'];
        $id = (int) $this->selectedIndicadorId;

        if (isset($indicadores[$id])) {
            $this->selectedIndicadorId = $id;
            return;
        }
        $this->selectedIndicadorId = $this->panel['alertas'][0] ?? array_key_first($indicadores);
    }

    private function detalleIndicador(array $panel): ?array
    {
        $ind = $panel['indicadores'][$this->selectedIndicadorId] ?? null;

        if (!$ind) {
            return null;
        }

        $anterior = $panel['series_anterior'][$ind['id']] ?? null;
        $reportados = array_filter($ind['meses'], fn ($m) => $m['valor'] !== null);

        $mejor = null;
        foreach ($reportados as $mes => $m) {
            if ($m['ratio'] !== null && ($mejor === null || $m['ratio'] > $reportados[$mejor]['ratio'])) {
                $mejor = $mes;
            }
        }

        return $ind + [
            'serie_actual'   => array_values(array_map(fn ($m) => $m['aplica'] ? $m['valor'] : null, $ind['meses'])),
            'serie_anterior' => $anterior['valores'] ?? array_fill(0, 12, null),
            'estados_mes'    => array_values(array_column($ind['meses'], 'estado')),
            'meta_anterior'  => $anterior['meta'] ?? null,
            'mejor_mes'      => $mejor,
        ];
    }

    private function datosGraficas(array $panel, ?array $detalle): array
    {
        $r = $panel['resumen'];

        return [
            'anio'     => $panel['anio'],
            'tendencia' => [
                'actual'   => $panel['tendencia'],
                'anterior' => $panel['tendencia_anterior'],
            ],
            'semaforo' => [$r['en_meta'], $r['en_riesgo'], $r['critico'], $r['sin_dato']],
            'areas'    => $panel['areas'],
            'cobertura' => $panel['cobertura'],
            'indicador' => $detalle ? [
                'nombre'      => $detalle['nombre'],
                'actual'      => $detalle['serie_actual'],
                'anterior'    => $detalle['serie_anterior'],
                'estados'     => $detalle['estados_mes'],
                'meta'        => $detalle['meta'],
                'descendente' => $detalle['descendente'],
            ] : null,
        ];
    }

    public function render()
    {
        $panel = $this->panel;
        $detalle = $this->detalleIndicador($panel);
        $graficas = $this->datosGraficas($panel, $detalle);
        $this->dispatch('executive-charts', graficas: $graficas);

        return view('livewire.executive-dashboard', [
            'catalogos' => Tablero::catalogos(),
            'panel'     => $panel,
            'resumen'   => $panel['resumen'],
            'detalle'   => $detalle,
            'graficas'  => $graficas,
            'meses'     => ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'],
        ])->layout('layouts.admin');
    }
}
