<?php

namespace App\Livewire;

use App\Models\User;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Buscador de colaboradores para formularios clásicos (POST): deja el id en
 * un input oculto y avisa al navegador con los eventos
 * "empleadoSeleccionado" / "empleadoLimpiado".
 */
class EmpleadoBuscador extends Component
{
    public string $search = '';
    public ?int $empleadoId = null;

    #[Locked] public string $name = 'user_id';
    #[Locked] public bool $invalido = false;

    public function mount(?int $seleccionado = null, string $name = 'user_id', bool $invalido = false): void
    {
        $this->name = $name;
        $this->invalido = $invalido;

        if ($seleccionado && User::whereKey($seleccionado)->exists()) {
            $this->empleadoId = $seleccionado;
        }
    }

    #[Computed]
    public function empleado(): ?User
    {
        return $this->empleadoId ? User::find($this->empleadoId, ['id', 'name', 'cedula']) : null;
    }

    public function seleccionarEmpleado(int $id): void
    {
        $empleado = User::find($id, ['id', 'name', 'cedula']);
        if (!$empleado) {
            return;
        }

        $this->empleadoId = $empleado->id;
        $this->invalido = false;
        $this->reset('search');
        unset($this->empleado);

        $this->dispatch('empleadoSeleccionado', empleado: $empleado->only(['id', 'cedula', 'name']));
    }

    public function limpiarEmpleado(): void
    {
        $this->reset(['empleadoId', 'search']);
        unset($this->empleado);
        $this->dispatch('empleadoLimpiado');
    }

    #[Computed]
    public function empleados(): Collection
    {
        $texto = trim($this->search);
        if (mb_strlen($texto) < 2) {
            return collect();
        }

        $like = '%' . addcslashes($texto, '%_\\') . '%';

        return User::where(fn ($q) => $q->where('name', 'like', $like)->orWhere('cedula', 'like', $like))
            ->orderBy('name')
            ->limit(10)
            ->get(['id', 'name', 'cedula']);
    }

    public function render()
    {
        return view('livewire.empleado-buscador');
    }
}
