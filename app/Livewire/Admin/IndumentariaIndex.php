<?php

namespace App\Livewire\Admin;

use App\Models\Indumentaria;
use App\Models\Ubicacion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class IndumentariaIndex extends Component
{
    use WithPagination;

    public const CACHE_FILTROS     = 'indumentarias.opciones_filtro';
    public const CACHE_UBICACIONES = 'ubicaciones.opciones';
    public const CACHE_QUITO_ID    = 'ubicaciones.quito_id';

    private const FILTROS = ['search', 'selectedTipo', 'selectedColor', 'selectedTalla', 'selectedUbicacion'];
    private const POR_PAGINA = 10;

    // Filtros (sincronizados con la URL, sintaxis Livewire 3)
    #[Url(except: '')] public string $search = '';
    #[Url(except: '')] public string $selectedTipo = '';
    #[Url(except: '')] public string $selectedColor = '';
    #[Url(except: '')] public string $selectedTalla = '';
    #[Url(except: '')] public string $selectedUbicacion = '';

    public function updated(string $property): void
    {
        if (in_array($property, self::FILTROS, true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset(self::FILTROS);
        $this->resetPage();
    }

    public function destroy(int $id): void
    {
        $indumentaria = Indumentaria::findOrFail($id);

        $this->authorize('delete', $indumentaria);

        $indumentaria->delete();
        Cache::forget(self::CACHE_FILTROS);

        session()->flash('message', 'Indumentaria eliminada correctamente.');
        // Ya no se manda a la página 1: render() corrige la página si quedó vacía.
    }

    /* ------------------------------------------------------------------
     |  Valores memorizados (se calculan una sola vez por request)
     * ------------------------------------------------------------------ */

    #[Computed]
    public function isOperador2(): bool
    {
        return Auth::user()->hasRole('operador2');
    }

    #[Computed]
    public function quitoId(): ?int
    {
        
        return Cache::remember(self::CACHE_QUITO_ID, now()->addDay(),
            fn () => Ubicacion::where('nombre', 'Quito')->value('id'));
    }

    #[Computed]
    public function opcionesFiltro(): array
    {        return Cache::remember(self::CACHE_FILTROS, now()->addMinutes(10), fn () => [
            'tipos'   => Indumentaria::whereNotNull('tipo')->where('tipo', '!=', '')->distinct()->orderBy('tipo')->pluck('tipo')->all(),
            'colores' => Indumentaria::whereNotNull('color')->where('color', '!=', '')->distinct()->orderBy('color')->pluck('color')->all(),
            'tallas'  => Indumentaria::whereNotNull('talla')->where('talla', '!=', '')->distinct()->orderBy('talla')->pluck('talla')->all(),
        ]);
    }

    #[Computed]
    public function ubicaciones(): array
    {
        $todas = Cache::remember(self::CACHE_UBICACIONES, now()->addHour(),
            fn () => Ubicacion::orderBy('nombre')->pluck('nombre', 'id')->all());

        if ($this->isOperador2) {
            return array_intersect_key($todas, [$this->quitoId => true]);
        }

        return $todas;
    }

    /* ------------------------------------------------------------------
     |  Consulta base con todos los filtros
     * ------------------------------------------------------------------ */

    protected function ubicacionFiltro(): ?int
    {
        if ($this->isOperador2) {
            return $this->quitoId ?? 0;
        }

        return $this->selectedUbicacion !== '' ? (int) $this->selectedUbicacion : null;
    }

    protected function baseQuery(): Builder
    {
        $ubicacionId = $this->ubicacionFiltro();

        $terms = array_slice(preg_split('/\s+/', trim($this->search), -1, PREG_SPLIT_NO_EMPTY), 0, 5);

        return Indumentaria::query()
            ->when($terms, function (Builder $q) use ($terms) {
                foreach ($terms as $term) {
                    $like = '%' . addcslashes($term, '%_\\') . '%';
                    $q->where(fn (Builder $sub) => $sub
                        ->where('nombre', 'like', $like)
                        ->orWhere('tipo', 'like', $like));
                }
            })
            ->when($this->selectedTipo !== '', fn (Builder $q) => $q->where('tipo', $this->selectedTipo))
            ->when($this->selectedColor !== '', fn (Builder $q) => $q->where('color', $this->selectedColor))
            ->when($this->selectedTalla !== '', fn (Builder $q) => $q->where('talla', $this->selectedTalla))
            ->when($ubicacionId !== null, fn (Builder $q) => $q->where(fn (Builder $qq) => $qq
                ->whereHas('inventarios', fn ($i) => $i->where('ubicacion_id', $ubicacionId))
                ->orWhereHas('inventariosUsados', fn ($i) => $i->where('ubicacion_id', $ubicacionId))));
    }

   
    protected function stockPorTipo(Builder $query, string $relacion, ?int $ubicacionId): Collection
    {
        $modelo  = new Indumentaria;
        $rel     = $modelo->{$relacion}();       
        $related = $rel->getRelated();
        $tabla   = $related->getTable();
        $fk      = $rel->getQualifiedForeignKeyName(); 
        $tablaIndu = $modelo->getTable();

        $ids = (clone $query)->toBase()->select($modelo->getQualifiedKeyName());

        return $related->newQuery()->toBase()  
            ->join($tablaIndu, $modelo->getQualifiedKeyName(), '=', $fk)
            ->whereIn($fk, $ids)
            ->when($ubicacionId !== null, fn ($q) => $q->where("{$tabla}.ubicacion_id", $ubicacionId))
            ->groupBy("{$tablaIndu}.tipo")
            ->selectRaw("{$tablaIndu}.tipo AS tipo, COALESCE(SUM({$tabla}.stock), 0) AS total")
            ->pluck('total', 'tipo');
    }

    public function render()
    {
        $query = $this->baseQuery();


        $nuevoPorTipo = $this->stockPorTipo($query, 'inventarios', null);
        $usadoPorTipo = $this->stockPorTipo($query, 'inventariosUsados', null);

        $totalPrendas = (clone $query)->count();
        $totalNuevo   = (int) $nuevoPorTipo->sum();
        $totalUsado   = (int) $usadoPorTipo->sum();

        $porTipo = $nuevoPorTipo->keys()->merge($usadoPorTipo->keys())->unique()
            ->mapWithKeys(fn ($tipo) => [
                $tipo => (int) ($nuevoPorTipo[$tipo] ?? 0) + (int) ($usadoPorTipo[$tipo] ?? 0),
            ])
            ->filter()         
            ->sortDesc();

        $chartTipoLabels = $porTipo->keys()->map(fn ($t) => $t !== '' ? $t : 'Sin tipo')->values()->all();
        $chartTipoData   = $porTipo->values()->all();
        $restringirAQuito = $this->isOperador2;
        $quitoId = $this->quitoId ?? 0;

        $relacionStock = function ($q) use ($restringirAQuito, $quitoId) {
            $q->with('ubicacion:id,nombre');
            if ($restringirAQuito) {
                $q->where('ubicacion_id', $quitoId);
            }
        };

        $paginar = fn () => (clone $query)
            ->with(['inventarios' => $relacionStock, 'inventariosUsados' => $relacionStock])
            ->orderByDesc('id')
            ->paginate(self::POR_PAGINA, ['*'], 'page', null, $totalPrendas);

        $indumentarias = $paginar();
        if ($indumentarias->isEmpty() && $indumentarias->currentPage() > 1) {
            $this->setPage($indumentarias->lastPage());
            $indumentarias = $paginar();
        }

        $this->dispatch('indumentaria-chart', labels: $chartTipoLabels, series: $chartTipoData);

        return view('livewire.admin.indumentaria-index', [
            'indumentarias'   => $indumentarias,
            'tipos'           => $this->opcionesFiltro['tipos'],
            'colores'         => $this->opcionesFiltro['colores'],
            'tallas'          => $this->opcionesFiltro['tallas'],
            'ubicaciones'     => $this->ubicaciones,
            'totalPrendas'    => $totalPrendas,
            'totalNuevo'      => $totalNuevo,
            'totalUsado'      => $totalUsado,
            'totalStock'      => $totalNuevo + $totalUsado,
            'chartTipoLabels' => $chartTipoLabels,
            'chartTipoData'   => $chartTipoData,
            'hayFiltros'      => collect(self::FILTROS)->contains(fn ($f) => $this->{$f} !== ''),
        ]);
    }
}