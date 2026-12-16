<?php

namespace App\Livewire;

use App\Models\IngresoIndumentaria;
use App\Models\Ubicacion;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class IngresosIndumentariaIndex extends Component
{
    use WithPagination;

    private const FILTROS = ['search', 'ubicacion', 'desde', 'hasta'];

    #[Url(except: '')] public string $search = '';
    #[Url(as: 'bodega', except: '')] public string $ubicacion = '';
    #[Url(except: '')] public string $desde = '';
    #[Url(except: '')] public string $hasta = '';

    public function updated(string $property): void
    {
        if (in_array($property, self::FILTROS, true)) {
            $this->resetPage();
        }
    }

    public function limpiarFiltros(): void
    {
        $this->reset(self::FILTROS);
        $this->resetPage();
    }

    #[Computed]
    public function ubicaciones(): array
    {
        return Ubicacion::visiblesPara()->orderBy('nombre')->pluck('nombre', 'id')->all();
    }

    public function render()
    {
        $like = '%' . addcslashes(trim($this->search), '%_\\') . '%';

        $query = IngresoIndumentaria::query()
            ->whereIn('ubicacion_id', array_keys($this->ubicaciones))
            ->when(trim($this->search) !== '', fn (Builder $q) => $q->where(fn (Builder $w) => $w
                ->whereHas('indumentaria', fn ($i) => $i->where('nombre', 'like', $like))
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $like))
                ->orWhere('observacion', 'like', $like)))
            ->when($this->ubicacion !== '', fn ($q) => $q->where('ubicacion_id', (int) $this->ubicacion))
            ->when($this->desde !== '', fn ($q) => $q->whereDate('created_at', '>=', $this->desde))
            ->when($this->hasta !== '', fn ($q) => $q->whereDate('created_at', '<=', $this->hasta));

        return view('livewire.ingresos-indumentaria-index', [
            'unidades'   => (int) (clone $query)->sum('cantidad'),
            'ingresos'   => $query->with(['indumentaria:id,nombre,color,talla', 'ubicacion:id,nombre', 'user:id,name'])
                ->latest('id')->paginate(15),
            'hayFiltros' => collect(self::FILTROS)->contains(fn ($f) => $this->{$f} !== ''),
        ]);
    }
}
