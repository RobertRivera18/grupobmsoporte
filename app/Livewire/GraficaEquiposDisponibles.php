<?php

namespace App\Livewire;

use App\Livewire\Concerns\DashboardWidget;
use App\Models\TipoEquipo;
use Livewire\Component;

class GraficaEquiposDisponibles extends Component
{
    use DashboardWidget;

    protected function placeholderHeight(): int
    {
        return 560;
    }

    public function render()
    {
        // Una sola consulta con dos subconteos. Antes: se cargaban TODOS los equipos
        // en memoria (with('equipos') sin usar) y se lanzaban 2 COUNT por cada tipo.
        $tipos = $this->rememberDashboard('equipos-asignados-libres', fn () => TipoEquipo::query()
            ->select('id', 'nombre')
            ->orderBy('id')
            ->withCount([
                // Asignados: tienen usuario o cuadrilla
                'equipos as asignados_count' => fn ($q) => $q->where(fn ($q) => $q
                    ->whereHas('users')
                    ->orWhereHas('cuadrilla')),
                // Libres: sin usuario ni cuadrilla
                'equipos as libres_count' => fn ($q) => $q
                    ->whereDoesntHave('users')
                    ->whereDoesntHave('cuadrilla'),
            ])
            ->get()
            ->map(fn ($t) => [
                'nombre'    => $t->nombre,
                'asignados' => (int) $t->asignados_count,
                'libres'    => (int) $t->libres_count,
            ])
            ->all()
        );

        $asignados = array_column($tipos, 'asignados');
        $libres = array_column($tipos, 'libres');

        return view('livewire.grafica-equipos-disponibles', [
            'labels'         => array_column($tipos, 'nombre'),
            'asignados'      => $asignados,
            'libres'         => $libres,
            'totalAsignados' => array_sum($asignados),
            'totalLibres'    => array_sum($libres),
        ]);
    }
}
