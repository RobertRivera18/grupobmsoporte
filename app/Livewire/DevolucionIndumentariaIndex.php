<?php

namespace App\Livewire;

use App\Models\DevolucionIndumentaria;
use App\Models\Ubicacion;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class DevolucionIndumentariaIndex extends Component
{
    use WithPagination;

    private const FILTROS = ['search', 'ubicacion', 'desde', 'hasta', 'origen'];

    #[Url(except: '')] public string $search = '';
    #[Url(as: 'bodega', except: '')] public string $ubicacion = '';
    #[Url(except: '')] public string $desde = '';
    #[Url(except: '')] public string $hasta = '';
    /** '' todas | normal | historica */
    #[Url(except: '')] public string $origen = '';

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

    protected function query(): Builder
    {
        $terms = array_slice(preg_split('/\s+/', trim($this->search), -1, PREG_SPLIT_NO_EMPTY), 0, 4);

        return DevolucionIndumentaria::query()
            ->visiblesPara()
            ->when($terms, function (Builder $q) use ($terms) {
                foreach ($terms as $t) {
                    $like = '%' . addcslashes($t, '%_\\') . '%';
                    $q->where(fn (Builder $w) => $w
                        ->whereHas('usuario', fn ($u) => $u->where('name', 'like', $like)->orWhere('cedula', 'like', $like))
                        ->orWhereHas('detalles.indumentaria', fn ($i) => $i->where('nombre', 'like', $like)));
                }
            })
            ->when($this->ubicacion !== '', fn ($q) => $q->where('ubicacion_id', (int) $this->ubicacion))
            ->when($this->desde !== '', fn ($q) => $q->whereDate('fecha_devolucion', '>=', $this->desde))
            ->when($this->hasta !== '', fn ($q) => $q->whereDate('fecha_devolucion', '<=', $this->hasta))
            ->when($this->origen === 'normal', fn ($q) => $q->where('es_historica', false))
            ->when($this->origen === 'historica', fn ($q) => $q->where('es_historica', true));
    }

    public function render()
    {
        $query = $this->query();

        $resumen = (clone $query)->toBase()
            ->join('devolucion_indumentaria_detalle as d', 'd.devolucion_id', '=', 'devoluciones_indumentaria.id')
            ->selectRaw('COUNT(DISTINCT devoluciones_indumentaria.id) AS devoluciones, COALESCE(SUM(d.cantidad_reutilizable), 0) AS reutilizables, COALESCE(SUM(d.cantidad_baja), 0) AS bajas')
            ->first();

        return view('livewire.devolucion-indumentaria-index', [
            'devoluciones' => $query
                ->with(['usuario:id,name,cedula', 'ubicacion:id,nombre', 'detalles.indumentaria:id,nombre,color,talla'])
                ->latest('fecha_devolucion')->latest('id')
                ->paginate(10),
            'resumen'    => $resumen,
            'hayFiltros' => collect(self::FILTROS)->contains(fn ($f) => $this->{$f} !== ''),
        ]);
    }
}
