<?php

namespace App\Livewire;

use App\Models\Cuadrilla;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class CuadrillaIndex extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $empresa = '';

    #[Url(except: '')]
    public string $estado = '';

    #[Url(except: '')]
    public string $ciudad = '';

    public function updating($property): void
    {
        if (in_array($property, ['search', 'empresa', 'estado', 'ciudad'], true)) {
            $this->resetPage();
        }
    }

    public function limpiarFiltros(): void
    {
        $this->reset(['search', 'empresa', 'estado', 'ciudad']);
        $this->resetPage();
    }

    public function actualizarEstado(int $cuadrillaId, bool $publicada): void
    {
        abort_unless(auth()->user()?->hasRole('Admin'), 403);

        $cuadrilla = $this->base()->findOrFail($cuadrillaId);
        $cuadrilla->estado = $publicada ? 1 : 0;
        $cuadrilla->save();

        $this->dispatch('swal', [
            'icon' => 'success',
            'title' => $cuadrilla->cua_nombre . ': ' . Cuadrilla::ESTADOS[$cuadrilla->estado],
            'toast' => true,
            'position' => 'top-end',
            'timer' => 2000,
            'showConfirmButton' => false,
        ]);
    }

    private function rol(): ?string
    {
        return auth()->user()->getRoleNames()->first();
    }

    /** Cuadrillas visibles para el rol actual (operadores: solo su ciudad). */
    private function base(): Builder
    {
        return Cuadrilla::query()->visiblesParaRol($this->rol());
    }

    private function resumen(): array
    {
        $fila = $this->base()
            ->selectRaw('COUNT(*) total, SUM(estado = 1) publicadas')
            ->first();

        return [
            'total' => (int) $fila->total,
            'publicadas' => (int) $fila->publicadas,
            'revision' => (int) $fila->total - (int) $fila->publicadas,
            'sinIntegrantes' => $this->base()->whereDoesntHave('usersActivos')->count(),
        ];
    }

    public function render()
    {
        $term = trim($this->search);
        $ciudadFija = array_key_exists((string) $this->rol(), Cuadrilla::CIUDAD_POR_ROL);

        $cuadrillas = $this->base()
            ->with('usersActivos:users.id,users.name')
            ->withCount('equiposActivos')
            ->when($term !== '', fn($q) => $q->where(fn($q) => $q
                ->where('cua_nombre', 'like', "%{$term}%")
                ->orWhereHas('usersActivos', fn($u) => $u->where('users.name', 'like', "%{$term}%"))))
            ->when($this->empresa !== '', fn($q) => $q->where('cua_empresa', (int) $this->empresa))
            ->when($this->estado !== '', fn($q) => $q->where('estado', (int) $this->estado))
            ->when(!$ciudadFija && $this->ciudad !== '', fn($q) => $q->where('cua_ciudad', (int) $this->ciudad))
            ->latest('id')
            ->paginate(15);

        return view('livewire.cuadrilla-index', [
            'cuadrillas' => $cuadrillas,
            'resumen' => $this->resumen(),
            'ciudadFija' => $ciudadFija,
            'esAdmin' => auth()->user()->hasRole('Admin'),
            'hayFiltros' => $term !== '' || $this->empresa !== '' || $this->estado !== '' || $this->ciudad !== '',
        ]);
    }
}
