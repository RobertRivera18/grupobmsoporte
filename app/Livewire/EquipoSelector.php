<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\Equipos;

class EquipoSelector extends Component
{
    public $search = '';
    public $selectedEquipoId = null;
    public $selectedEquipoNombre = '';
    public $isOpen = false;

    protected $listeners = ['setEquipoId' => 'cargarEquipo', 'resetEquipoSelector' => 'resetSelection'];

    public function mount($equipoId = null)
    {
        if ($equipoId) {
            $this->cargarEquipo($equipoId);
        }
    }

    public function cargarEquipo($id)
    {
        if (!$id) {
            $this->resetSelection();
            return;
        }

        $equipo = Equipos::find($id);
        if ($equipo) {
            $this->selectedEquipoId = $equipo->id;
            $this->selectedEquipoNombre = "{$equipo->nombre} - {$equipo->marca} ({$equipo->serie})";
        }
    }

    public function selectEquipo($id)
    {
        $equipo = Equipos::find($id);
        if ($equipo) {
            $this->selectedEquipoId = $equipo->id;
            $this->selectedEquipoNombre = "{$equipo->nombre} - {$equipo->marca} ({$equipo->serie})";
            $this->isOpen = false;
            $this->search = '';
            $this->dispatch('equipoSelected', $equipo->id);
        }
    }

    public function resetSelection()
    {
        $this->selectedEquipoId = null;
        $this->selectedEquipoNombre = '';
        $this->search = '';
        $this->isOpen = false;
        $this->dispatch('equipoSelected', null);
    }

    public function render()
    {
        $equipos = [];

        if ($this->isOpen && strlen($this->search) >= 1) {
            $equipos = Equipos::where('datos', 1)
                ->where(function ($query) {
                    $query->where('nombre', 'like', '%' . $this->search . '%')
                        ->orWhere('marca', 'like', '%' . $this->search . '%')
                        ->orWhere('serie', 'like', '%' . $this->search . '%');
                })
                ->orderBy('nombre')
                ->take(10)
                ->get();
        }

        return view('livewire.equipo-selector', [
            'equipos' => $equipos,
        ]);
    }
}
