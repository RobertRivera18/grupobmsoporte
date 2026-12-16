<?php

namespace App\Livewire;

use App\Models\EntregaIndumentaria;
use App\Models\Ubicacion;
use App\Services\StockIndumentariaService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class EntregaIndumentariasIndex extends Component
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

    /**
     * Anula una entrega y devuelve el stock a la bodega. No se permite si es
     * histórica o si el colaborador ya devolvió parte de esas prendas.
     */
    public function eliminar(int $id): void
    {
        $stock = app(StockIndumentariaService::class);

        try {
            $mensaje = DB::transaction(function () use ($id, $stock) {
                $entrega = EntregaIndumentaria::visiblesPara()->with('detalles')->lockForUpdate()->find($id);

                if (!$entrega) {
                    return ['error', 'La entrega ya no existe.'];
                }
                if ($entrega->es_historica) {
                    return ['warning', 'Las entregas históricas se generan con una devolución y no pueden eliminarse.'];
                }

                // Lo devuelto no puede quedar por encima de lo entregado.
                $porPrenda = $entrega->detalles->groupBy('indumentaria_id')->map->sum('cantidad');
                $saldo = $stock->saldoColaborador($entrega->user_id, $porPrenda->keys()->all())->keyBy('id');

                $conflicto = $porPrenda->first(fn ($cant, $idPrenda) => ($saldo[$idPrenda]['entregado'] ?? 0) - ($saldo[$idPrenda]['devuelto'] ?? 0) - $cant < 0);
                if ($conflicto !== null) {
                    return ['warning', 'No se puede eliminar: el colaborador ya devolvió prendas de esta entrega.'];
                }

                foreach ($entrega->detalles as $detalle) {
                    $stock->sumar($detalle->indumentaria_id, $entrega->ubicacion_id, $detalle->tipo_inventario, $detalle->cantidad);
                }

                $entrega->detalles()->delete();
                $entrega->delete();

                return ['success', 'Entrega eliminada y stock restaurado.'];
            });
        } catch (\Throwable $e) {
            report($e);
            $mensaje = ['error', 'No se pudo eliminar la entrega.'];
        }

        $this->dispatch('toast', icon: $mensaje[0], title: $mensaje[1]);
    }

    protected function query(): Builder
    {
        $terms = array_slice(preg_split('/\s+/', trim($this->search), -1, PREG_SPLIT_NO_EMPTY), 0, 4);

        return EntregaIndumentaria::query()
            ->visiblesPara()
            ->when($terms, function (Builder $q) use ($terms) {
                foreach ($terms as $t) {
                    $like = '%' . addcslashes($t, '%_\\') . '%';
                    $q->where(fn (Builder $w) => $w
                        ->whereHas('empleado', fn ($u) => $u->where('name', 'like', $like)->orWhere('cedula', 'like', $like))
                        ->orWhereHas('detalles.indumentaria', fn ($i) => $i->where('nombre', 'like', $like)));
                }
            })
            ->when($this->ubicacion !== '', fn ($q) => $q->where('ubicacion_id', (int) $this->ubicacion))
            ->when($this->desde !== '', fn ($q) => $q->whereDate('fecha_entrega', '>=', $this->desde))
            ->when($this->hasta !== '', fn ($q) => $q->whereDate('fecha_entrega', '<=', $this->hasta))
            ->when($this->origen === 'normal', fn ($q) => $q->where('es_historica', false))
            ->when($this->origen === 'historica', fn ($q) => $q->where('es_historica', true));
    }

    public function render()
    {
        $query = $this->query();

        $resumen = (clone $query)->toBase()
            ->join('entrega_indumentaria_detalle as d', 'd.entrega_id', '=', 'entregas_indumentaria.id')
            ->selectRaw('COUNT(DISTINCT entregas_indumentaria.id) AS entregas, COUNT(DISTINCT entregas_indumentaria.user_id) AS colaboradores, COALESCE(SUM(d.cantidad), 0) AS unidades')
            ->first();

        return view('livewire.entrega-indumentarias-index', [
            'entregas' => $query
                ->with(['empleado:id,name,cedula', 'ubicacion:id,nombre', 'detalles.indumentaria:id,nombre,color,talla'])
                ->latest('fecha_entrega')->latest('id')
                ->paginate(10),
            'resumen'    => $resumen,
            'hayFiltros' => collect(self::FILTROS)->contains(fn ($f) => $this->{$f} !== ''),
        ]);
    }
}
