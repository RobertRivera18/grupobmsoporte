<?php

namespace App\Livewire;

use App\Models\TraspasoIndumentaria;
use App\Models\Ubicacion;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class TraspasosIndumentariaIndex extends Component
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
        return Ubicacion::orderBy('nombre')->pluck('nombre', 'id')->all();
    }

    public function render()
    {
        $like = '%' . addcslashes(trim($this->search), '%_\\') . '%';
        $visibles = Ubicacion::visiblesPara()->pluck('id')->all();

        $query = TraspasoIndumentaria::query()
            // operador2 solo ve traslados que salen o llegan a sus bodegas.
            ->where(fn (Builder $q) => $q->whereIn('ubicacion_origen_id', $visibles)->orWhereIn('ubicacion_destino_id', $visibles))
            ->when(trim($this->search) !== '', fn (Builder $q) => $q->where(fn (Builder $w) => $w
                ->whereHas('detalles.indumentaria', fn ($i) => $i->where('nombre', 'like', $like))
                ->orWhere('observacion', 'like', $like)))
            ->when($this->ubicacion !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('ubicacion_origen_id', (int) $this->ubicacion)
                ->orWhere('ubicacion_destino_id', (int) $this->ubicacion)))
            ->when($this->desde !== '', fn ($q) => $q->whereDate('fecha', '>=', $this->desde))
            ->when($this->hasta !== '', fn ($q) => $q->whereDate('fecha', '<=', $this->hasta));

        return view('livewire.traspasos-indumentaria-index', [
            'traspasos' => $query->with(['origen:id,nombre', 'destino:id,nombre', 'detalles.indumentaria:id,nombre,color,talla'])
                ->latest('fecha')->latest('id')->paginate(10),
            'hayFiltros' => collect(self::FILTROS)->contains(fn ($f) => $this->{$f} !== ''),
        ]);
    }
}
