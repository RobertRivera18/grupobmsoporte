<?php

namespace App\Livewire;

use App\Models\SolicitudDesvinculacion;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class DesvinculacionIndex extends Component
{
    use WithPagination;

    protected $paginationTheme = 'tailwind';
    public string $search = '';
    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $solicitudes = SolicitudDesvinculacion::with(['user', 'cuadrilla', 'equiposDetalle'])
            ->when(trim($this->search), function ($query) {
                $searchTerm = '%' . trim($this->search) . '%';
                $query->whereHas('user', function ($q) use ($searchTerm) {
                    $q->where('name', 'like', $searchTerm)
                        ->orWhere('cedula', 'like', $searchTerm);
                });
            })
            ->latest()
            ->paginate(10);

        $stats = SolicitudDesvinculacion::select([
            DB::raw('COUNT(*) as total'),
            DB::raw("COUNT(CASE WHEN etapa != 'completado' THEN 1 END) as en_proceso"),
            DB::raw("COUNT(CASE WHEN etapa = 'completado' THEN 1 END) as finalizadas")
        ])->first();

        return view('livewire.desvinculacion-index', [
            'solicitudes'        => $solicitudes,
            'totalSolicitudes'  => $stats->total ?? 0,
            'enProcesoCount'    => $stats->en_proceso ?? 0,
            'finalizadasCount'  => $stats->finalizadas ?? 0,
        ]);
    }
}
