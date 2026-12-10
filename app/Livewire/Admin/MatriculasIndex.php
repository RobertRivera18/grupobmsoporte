<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Vehiculo;
use App\Livewire\Concerns\EditaVehiculo;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class MatriculasIndex extends Component
{
    use WithPagination;
    use EditaVehiculo;

    public $diasProximos = 30;
    public $search = '';

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingDiasProximos()
    {
        $this->resetPage();
    }

    public function renovarMatricula($vehiculoId)
    {
        $vehiculo = Vehiculo::findOrFail($vehiculoId);

        $baseDate = $vehiculo->fecha_matriculacion && $vehiculo->fecha_matriculacion->isFuture()
            ? $vehiculo->fecha_matriculacion->copy()
            : Carbon::today();

        $nuevaFecha = $baseDate->addYear();

        $vehiculo->update([
            'fecha_matriculacion' => $nuevaFecha
        ]);

        DB::table('notifications')
            ->where('data->vehiculo_id', $vehiculo->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        session()->flash('message', "Matrícula del vehículo {$vehiculo->placa} renovada exitosamente hasta el {$nuevaFecha->format('d/m/Y')}.");
    }

    private function aplicarBusqueda($query)
    {
        return $query->when($this->search, function ($q) {
            $q->where(function ($sub) {
                $sub->where('placa', 'like', '%' . $this->search . '%')
                    ->orWhere('marca', 'like', '%' . $this->search . '%')
                    ->orWhere('modelo', 'like', '%' . $this->search . '%');
            });
        });
    }

    public function render()
    {
        $vencidos = $this->aplicarBusqueda(Vehiculo::matriculaVencida())
            ->orderBy('fecha_matriculacion', 'asc')
            ->get();

        $proximos = $this->aplicarBusqueda(Vehiculo::proximosAMatricular($this->diasProximos))
            ->orderBy('fecha_matriculacion', 'asc')
            ->get();

        $alDia = $this->aplicarBusqueda(Vehiculo::matriculaAlDia($this->diasProximos))
            ->orderBy('fecha_matriculacion', 'asc')
            ->paginate(10);

        return view('livewire.admin.matriculas-index', compact('vencidos', 'proximos', 'alDia'));
    }
}