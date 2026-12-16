<?php

namespace App\Livewire\Admin;

use App\Models\Indumentaria;
use App\Models\Ubicacion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class IndumentariaIndex extends Component
{
    use WithPagination;

    public const CACHE_UBICACIONES = 'ubicaciones.opciones';

    private const FILTROS = ['search', 'selectedTipo', 'selectedColor', 'selectedTalla', 'selectedUbicacion', 'stock'];

    public const ORDENES = [
        'recientes'  => 'Más recientes',
        'nombre'     => 'Nombre (A-Z)',
        'stock_desc' => 'Mayor stock',
        'stock_asc'  => 'Menor stock',
    ];

    public const ESTADOS_STOCK = [
        'con' => 'Con stock',
        'sin' => 'Sin stock',
    ];

    // Filtros (sincronizados con la URL)
    #[Url(except: '')] public string $search = '';
    #[Url(as: 'tipo', except: '')] public string $selectedTipo = '';
    #[Url(as: 'color', except: '')] public string $selectedColor = '';
    #[Url(as: 'talla', except: '')] public string $selectedTalla = '';
    #[Url(as: 'bodega', except: '')] public string $selectedUbicacion = '';
    #[Url(except: '')] public string $stock = '';
    #[Url(except: 'recientes')] public string $orden = 'recientes';
    #[Url(except: 10)] public int $porPagina = 10;

    public function updated(string $property): void
    {
        if (in_array($property, [...self::FILTROS, 'orden', 'porPagina'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset(self::FILTROS);
        $this->resetPage();
    }

    /** Filtra por tipo al hacer clic en la gráfica o en la etiqueta de una fila. */
    public function filtrarTipo(string $tipo): void
    {
        $this->selectedTipo = $this->selectedTipo === $tipo ? '' : $tipo;
        $this->resetPage();
    }

    public function destroy(int $id): void
    {
        $indumentaria = Indumentaria::find($id);

        if (!$indumentaria) {
            $this->toast('error', 'La indumentaria ya no existe.');
            return;
        }

        if (Gate::denies('delete', $indumentaria)) {
            $this->toast('error', 'No tienes permiso para eliminar indumentarias.');
            return;
        }

        // Las tablas de movimientos tienen ON DELETE CASCADE: borrarla destruiría el kárdex.
        if ($movimientos = $indumentaria->resumenMovimientos()) {
            $this->toast('warning', "No se puede eliminar «{$indumentaria->nombre}»: tiene {$movimientos} registrados.");
            return;
        }

        $indumentaria->delete(); // El modelo limpia caché e imagen.

        $this->toast('success', "«{$indumentaria->nombre}» eliminada.");
    }

    private function toast(string $icon, string $title): void
    {
        $this->dispatch('toast', icon: $icon, title: $title);
    }

    /* ------------------------------------------------------------------
     |  Valores memorizados
     * ------------------------------------------------------------------ */

    #[Computed]
    public function restringidaAQuito(): bool
    {
        return Ubicacion::restringidaAQuito();
    }

    #[Computed]
    public function opcionesFiltro(): array
    {
        $distintos = fn (string $col) => Indumentaria::whereNotNull($col)->where($col, '!=', '')
            ->distinct()->orderBy($col)->pluck($col)->all();

        return Cache::remember(Indumentaria::CACHE_FILTROS, now()->addMinutes(10), fn () => [
            'tipos'   => $distintos('tipo'),
            'colores' => $distintos('color'),
            'tallas'  => $distintos('talla'),
        ]);
    }

    #[Computed]
    public function ubicaciones(): array
    {
        $todas = Cache::remember(self::CACHE_UBICACIONES, now()->addHour(),
            fn () => Ubicacion::orderBy('nombre')->pluck('nombre', 'id')->all());

        return $this->restringidaAQuito
            ? array_intersect_key($todas, [Ubicacion::quitoId() => true])
            : $todas;
    }

    /* ------------------------------------------------------------------
     |  Consultas
     * ------------------------------------------------------------------ */

    /** Bodega aplicada a filtros y totales (operador2 siempre Quito). */
    protected function ubicacionFiltro(): ?int
    {
        if ($this->restringidaAQuito) {
            return Ubicacion::quitoId() ?? 0;
        }

        return $this->selectedUbicacion !== '' ? (int) $this->selectedUbicacion : null;
    }

    /** Restringe una relación de inventario a la bodega filtrada. */
    protected function porBodega(?int $ubicacionId): \Closure
    {
        return fn ($q) => $q->when($ubicacionId !== null, fn ($qq) => $qq->where('ubicacion_id', $ubicacionId));
    }

    protected function baseQuery(?int $ubicacionId): Builder
    {
        $terms = array_slice(preg_split('/\s+/', trim($this->search), -1, PREG_SPLIT_NO_EMPTY), 0, 5);
        $stockPositivo = fn ($q) => $this->porBodega($ubicacionId)($q->where('stock', '>', 0));

        return Indumentaria::query()
            ->when($terms, function (Builder $q) use ($terms) {
                foreach ($terms as $term) {
                    $like = '%' . addcslashes($term, '%_\\') . '%';
                    $q->where(fn (Builder $sub) => $sub
                        ->where('nombre', 'like', $like)
                        ->orWhere('tipo', 'like', $like)
                        ->orWhere('color', 'like', $like)
                        ->orWhere('talla', 'like', $like));
                }
            })
            ->when($this->selectedTipo !== '', fn (Builder $q) => $q->where('tipo', $this->selectedTipo))
            ->when($this->selectedColor !== '', fn (Builder $q) => $q->where('color', $this->selectedColor))
            ->when($this->selectedTalla !== '', fn (Builder $q) => $q->where('talla', $this->selectedTalla))
            ->when($ubicacionId !== null, fn (Builder $q) => $q->where(fn (Builder $qq) => $qq
                ->whereHas('inventarios', $this->porBodega($ubicacionId))
                ->orWhereHas('inventariosUsados', $this->porBodega($ubicacionId))))
            ->when($this->stock === 'con', fn (Builder $q) => $q->where(fn (Builder $qq) => $qq
                ->whereHas('inventarios', $stockPositivo)
                ->orWhereHas('inventariosUsados', $stockPositivo)))
            ->when($this->stock === 'sin', fn (Builder $q) => $q
                ->whereDoesntHave('inventarios', $stockPositivo)
                ->whereDoesntHave('inventariosUsados', $stockPositivo));
    }

    /** Stock (nuevo o usado) agrupado por tipo para las prendas filtradas. */
    protected function stockPorTipo(Builder $query, string $relacion, ?int $ubicacionId): Collection
    {
        $modelo = new Indumentaria;
        $rel = $modelo->{$relacion}();
        $tabla = $rel->getRelated()->getTable();
        $tablaIndu = $modelo->getTable();
        $fk = $rel->getQualifiedForeignKeyName();

        $ids = (clone $query)->toBase()->select($modelo->getQualifiedKeyName());

        return $rel->getRelated()->newQuery()->toBase()
            ->join($tablaIndu, $modelo->getQualifiedKeyName(), '=', $fk)
            ->whereIn($fk, $ids)
            ->when($ubicacionId !== null, fn ($q) => $q->where("{$tabla}.ubicacion_id", $ubicacionId))
            ->groupBy("{$tablaIndu}.tipo")
            ->selectRaw("{$tablaIndu}.tipo AS tipo, COALESCE(SUM({$tabla}.stock), 0) AS total")
            ->pluck('total', 'tipo');
    }

    public function render()
    {
        $ubicacionId = $this->ubicacionFiltro();
        $query = $this->baseQuery($ubicacionId);

        $nuevoPorTipo = $this->stockPorTipo($query, 'inventarios', $ubicacionId);
        $usadoPorTipo = $this->stockPorTipo($query, 'inventariosUsados', $ubicacionId);

        $totalPrendas = (clone $query)->count();
        $totalNuevo = (int) $nuevoPorTipo->sum();
        $totalUsado = (int) $usadoPorTipo->sum();

        $porTipo = $nuevoPorTipo->keys()->merge($usadoPorTipo->keys())->unique()
            ->mapWithKeys(fn ($tipo) => [$tipo => (int) ($nuevoPorTipo[$tipo] ?? 0) + (int) ($usadoPorTipo[$tipo] ?? 0)])
            ->filter()
            ->sortDesc();

        $chart = [
            'keys'   => $porTipo->keys()->values()->all(),
            'labels' => $porTipo->keys()->map(fn ($t) => Indumentaria::etiquetaTipo($t))->values()->all(),
            'series' => $porTipo->values()->all(),
        ];

        $porBodega = $this->porBodega($ubicacionId);
        $relacionStock = fn ($q) => $porBodega($q->with('ubicacion:id,nombre')->orderByDesc('stock'));
        $porPagina = in_array($this->porPagina, [10, 25, 50], true) ? $this->porPagina : 10;

        $paginar = fn () => (clone $query)
            ->with(['inventarios' => $relacionStock, 'inventariosUsados' => $relacionStock])
            ->withSum(['inventarios as total_nuevo' => $porBodega], 'stock')
            ->withSum(['inventariosUsados as total_usado' => $porBodega], 'stock')
            ->when($this->orden === 'nombre', fn ($q) => $q->orderBy('nombre')->orderBy('talla'))
            ->when(in_array($this->orden, ['stock_desc', 'stock_asc'], true), fn ($q) => $q
                ->orderByRaw('COALESCE(total_nuevo, 0) + COALESCE(total_usado, 0) ' . ($this->orden === 'stock_asc' ? 'ASC' : 'DESC')))
            ->orderByDesc('id')
            ->paginate($porPagina, ['*'], 'page', null, $totalPrendas);

        $indumentarias = $paginar();
        if ($indumentarias->isEmpty() && $indumentarias->currentPage() > 1) {
            $this->setPage($indumentarias->lastPage());
            $indumentarias = $paginar();
        }

        $this->dispatch('indumentaria-chart', ...$chart);

        return view('livewire.admin.indumentaria-index', [
            'indumentarias' => $indumentarias,
            'tipos'         => $this->opcionesFiltro['tipos'],
            'colores'       => $this->opcionesFiltro['colores'],
            'tallas'        => $this->opcionesFiltro['tallas'],
            'ubicaciones'   => $this->ubicaciones,
            'totalPrendas'  => $totalPrendas,
            'totalNuevo'    => $totalNuevo,
            'totalUsado'    => $totalUsado,
            'totalStock'    => $totalNuevo + $totalUsado,
            'chart'         => $chart,
            'hayFiltros'    => collect(self::FILTROS)->contains(fn ($f) => $this->{$f} !== ''),
            'bodegaActual'  => $ubicacionId !== null ? ($this->ubicaciones[$ubicacionId] ?? null) : null,
        ]);
    }
}
