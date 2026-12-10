<?php

namespace App\Livewire;

use App\Livewire\Concerns\DashboardWidget;
use App\Models\Cuadrilla;
use Livewire\Component;

class TotalResource extends Component
{
    use DashboardWidget;

    protected function placeholderHeight(): int
    {
        return 640;
    }

    public function render()
    {
        $data = $this->rememberDashboard('total-resource', function () {
            // Una sola consulta agrupada en lugar de un COUNT por ciudad.
            $porCiudad = Cuadrilla::query()
                ->selectRaw('cua_ciudad, COUNT(*) as total')
                ->whereIn('cua_ciudad', [1, 2])
                ->groupBy('cua_ciudad')
                ->pluck('total', 'cua_ciudad');

            return [
                'cuadrillas'    => Cuadrilla::latest()->take(3)->get(),
                'cuadrillasgye' => (int) ($porCiudad[1] ?? 0),
                'cuadrillasuio' => (int) ($porCiudad[2] ?? 0),
            ];
        });

        return view('livewire.total-resource', $data);
    }
}
