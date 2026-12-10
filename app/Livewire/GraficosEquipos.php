<?php

namespace App\Livewire;

use App\Livewire\Concerns\DashboardWidget;
use App\Models\TipoEquipo;
use Livewire\Component;

class GraficosEquipos extends Component
{
    use DashboardWidget;

    public function render()
    {
        $tipos = $this->rememberDashboard('equipos-por-tipo', fn () => TipoEquipo::query()
            ->select('id', 'nombre')
            ->orderBy('id')
            ->withCount('equipos')
            ->get()
            ->map(fn ($t) => ['nombre' => $t->nombre, 'total' => (int) $t->equipos_count])
            ->all()
        );

        return view('livewire.graficos-equipos', [
            'labels' => array_column($tipos, 'nombre'),
            'values' => array_column($tipos, 'total'),
        ]);
    }
}
