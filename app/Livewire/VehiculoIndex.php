<?php
namespace App\Livewire;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Vehiculo;
use App\Livewire\Concerns\EditaVehiculo;

class VehiculoIndex extends Component
{
    use WithPagination;
    use EditaVehiculo;

    public $search = '';

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function destroy($id)
    {
        $vehiculo = Vehiculo::findOrFail($id);
        $vehiculo->delete();

        session()->flash('message', 'Vehículo eliminado con éxito.');
    }

    public function render()
    {
        $vehiculos = Vehiculo::with('ultimoMovimiento')
            ->when($this->search, function ($query) {
                $search = '%' . $this->search . '%';
                $query->where('placa', 'like', $search)
                      ->orWhere('marca', 'like', $search)
                      ->orWhere('modelo', 'like', $search);
            })
            ->latest('id')
            ->paginate(10);

        return view('livewire.vehiculo-index', compact('vehiculos'));
    }
}