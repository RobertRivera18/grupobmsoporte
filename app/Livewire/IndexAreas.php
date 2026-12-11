<?php

namespace App\Livewire;

use App\Models\Area;
use App\Services\IndicadoresDashboardService as Tablero;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Session;
use Livewire\Attributes\Url;
use Livewire\Component;

class IndexAreas extends Component
{
    #[Session]
    public string $viewMode = 'grid';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'orden', except: 'nombre')]
    public string $orden = 'nombre';

    private const ORDENES = ['nombre', 'cumplimiento', 'indicadores'];

    public function updatedViewMode(): void
    {
        $this->viewMode = in_array($this->viewMode, ['grid', 'list'], true) ? $this->viewMode : 'grid';
    }

    public function updatedOrden(): void
    {
        $this->orden = in_array($this->orden, self::ORDENES, true) ? $this->orden : 'nombre';
    }

    public function eliminar(int $id): void
    {
        $area = Area::withCount(['indicadores', 'auditoriaProcesos'])->find($id);

        if (!$area) {
            $this->toast('error', 'El área ya no existe.');
            return;
        }

        Gate::authorize('delete', $area);

        // indicadores y procesos se borran en cascada: se bloquea para no perder histórico.
        if ($area->indicadores_count > 0 || $area->auditoria_procesos_count > 0) {
            $this->toast('warning', "No se puede eliminar «{$area->nombre}»: tiene {$area->indicadores_count} indicador(es) y {$area->auditoria_procesos_count} proceso(s) de auditoría asociados.");
            return;
        }

        $area->delete();
        unset($this->areas);
        $this->toast('success', "Área «{$area->nombre}» eliminada.");
    }

    /** Admin ve todas las áreas; el resto, solo las que tiene a cargo. */
    #[Computed]
    public function areas()
    {
        $user = auth()->user();
        $anio = (int) now()->year;

        $cumplimiento = collect((new Tablero($anio))->panel()['areas'])->keyBy('id');

        $areas = Area::query()
            ->with('responsable:id,name')
            ->withCount(['indicadores', 'auditoriaProcesos'])
            ->unless($user->can('create', Area::class), fn ($q) => $q->where('responsable_id', $user->id))
            ->when($this->search !== '', function ($q) {
                $term = '%' . trim($this->search) . '%';
                $q->where(fn ($q) => $q->where('nombre', 'like', $term)
                    ->orWhereHas('responsable', fn ($r) => $r->where('name', 'like', $term)));
            })
            ->orderBy('nombre')
            ->get()
            ->each(function (Area $area) use ($cumplimiento) {
                $datos = $cumplimiento->get($area->id);
                $area->cumplimiento = $datos['promedio'] ?? null;
                $area->estado = $datos['estado'] ?? Tablero::ESTADO_SIN_DATO;
                $area->en_meta = $datos['en_meta'] ?? 0;
            });

        return match ($this->orden) {
            'cumplimiento' => $areas->sortByDesc(fn ($a) => $a->cumplimiento ?? -INF)->values(),
            'indicadores'  => $areas->sortByDesc('indicadores_count')->values(),
            default        => $areas,
        };
    }

    #[Computed]
    public function resumen(): array
    {
        $areas = $this->areas;
        $conDato = $areas->whereNotNull('cumplimiento');

        return [
            'areas'          => $areas->count(),
            'indicadores'    => $areas->sum('indicadores_count'),
            'sin_responsable' => $areas->whereNull('responsable_id')->count(),
            'cumplimiento'   => $conDato->isEmpty() ? null : round($conDato->avg('cumplimiento'), 1),
        ];
    }

    private function toast(string $icon, string $title): void
    {
        $this->dispatch('toast', icon: $icon, title: $title);
    }

    public function render()
    {
        return view('livewire.index-areas', [
            'anio' => (int) now()->year,
            'puedeGestionar' => auth()->user()->can('create', Area::class),
        ]);
    }
}
