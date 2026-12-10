<?php

namespace App\Livewire;

use App\Livewire\Concerns\DashboardWidget;
use App\Models\Report;
use Livewire\Component;

class GraficaRecargas extends Component
{
    use DashboardWidget;

    public function render()
    {
        // Últimos 6 reportes (antes se tomaban los 6 más antiguos), en orden cronológico.
        $reportes = $this->rememberDashboard('recargas', fn () => Report::query()
            ->select('id', 'mes', 'total')
            ->latest('id')
            ->take(6)
            ->get()
            ->reverse()
            ->values()
        );

        return view('livewire.grafica-recargas', [
            'labels'  => $reportes->pluck('mes')->all(),
            'totales' => $reportes->pluck('total')->map(fn ($v) => (float) $v)->all(),
        ]);
    }
}
