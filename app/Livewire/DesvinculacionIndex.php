<?php

namespace App\Livewire;

use App\Models\SolicitudDesvinculacion;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class DesvinculacionIndex extends Component
{
    use WithPagination;

    private const POR_PAGINA = 12;

    #[Url(except: '')]
    public string $search = '';

    /** '' | en_proceso | completadas */
    #[Url(except: '')]
    public string $filtro = '';

    public function updating($propiedad): void
    {
        if (in_array($propiedad, ['search', 'filtro'], true)) {
            $this->resetPage();
        }
    }

    public function limpiarFiltros(): void
    {
        $this->reset('search', 'filtro');
        $this->resetPage();
    }

    private function aplicarFiltro(Builder $query): Builder
    {
        return match ($this->filtro) {
            'en_proceso' => $query->enProceso(),
            'completadas' => $query->completadas(),
            default => $query,
        };
    }

    private function estadisticas(): array
    {
        $completadas = implode(',', array_fill(0, count(SolicitudDesvinculacion::ETAPAS_COMPLETADAS), '?'));

        // Un único recorrido de la tabla para las tres tarjetas
        $fila = SolicitudDesvinculacion::query()
            ->toBase()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("COALESCE(SUM(etapa IN ({$completadas})), 0) as completadas", SolicitudDesvinculacion::ETAPAS_COMPLETADAS)
            ->first();

        $total = (int) $fila->total;

        return [
            '' => $total,
            'completadas' => (int) $fila->completadas,
            'en_proceso' => $total - (int) $fila->completadas,
        ];
    }

    public function render()
    {
        $texto = trim($this->search);

        $solicitudes = $this->aplicarFiltro(SolicitudDesvinculacion::query())
            ->select('id', 'user_id', 'cuadrilla_id', 'etapa', 'devolver_credencial', 'devolver_uniforme', 'comprobante', 'created_at')
            ->with(['user:id,name,cedula', 'cuadrilla:id,cua_nombre'])
            ->withCount([
                'equiposDetalle',
                'equiposDetalle as faltantes_count' => fn($q) => $q->where('destino', 'faltante'),
                'descuentos',
            ])
            ->withSum('descuentos', 'valor')
            ->when($texto !== '', function ($query) use ($texto) {
                $like = "%{$texto}%";
                $query->where(fn($q) => $q
                    ->whereHas('user', fn($u) => $u->where('name', 'like', $like)->orWhere('cedula', 'like', $like))
                    ->orWhereHas('cuadrilla', fn($c) => $c->where('cua_nombre', 'like', $like)));
            })
            ->latest()
            ->paginate(self::POR_PAGINA);

        return view('livewire.desvinculacion-index', [
            'solicitudes' => $solicitudes,
            'stats' => $this->estadisticas(),
            'hayFiltros' => $texto !== '' || $this->filtro !== '',
        ]);
    }
}
