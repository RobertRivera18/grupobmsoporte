<?php

namespace App\Livewire;

use App\Livewire\Concerns\DashboardWidget;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class TicketsUsers extends Component
{
    use DashboardWidget;

    protected function placeholderHeight(): int
    {
        return 480;
    }

    public function render()
    {
        // Una sola consulta agrupada por estado (1 = abierto, 2 = cerrado). Sin caché: es por usuario y barata.
        $porEstado = Auth::user()
            ->tickets()
            ->selectRaw('tick_estado, COUNT(*) as total')
            ->whereIn('tick_estado', [1, 2])
            ->groupBy('tick_estado')
            ->pluck('total', 'tick_estado');

        $abiertos = (int) ($porEstado[1] ?? 0);
        $cerrados = (int) ($porEstado[2] ?? 0);

        return view('livewire.tickets-users', [
            'abiertos' => $abiertos,
            'cerrados' => $cerrados,
            'total'    => $abiertos + $cerrados,
        ]);
    }
}
