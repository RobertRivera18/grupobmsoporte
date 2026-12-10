<?php

namespace App\Livewire;

use App\Livewire\Concerns\DashboardWidget;
use App\Models\User;
use Livewire\Component;

class AdminTicketsChart extends Component
{
    use DashboardWidget;

    public function render()
    {
        // Se pasa a la vista (no como propiedad pública) para no serializarlo en el snapshot de Livewire.
        $chartData = $this->rememberDashboard('tickets-por-admin', function () {
            $admins = User::role('Admin')
                ->select('users.id', 'users.name')
                ->withCount('ticketsAsignados')
                ->get();

            return [
                'labels' => $admins->pluck('name')->all(),
                'data'   => $admins->pluck('tickets_asignados_count')->all(),
            ];
        });

        return view('livewire.admin-tickets-chart', compact('chartData'));
    }
}
