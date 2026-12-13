<?php

namespace App\Livewire;

use App\Models\Report;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class ReportRecargas extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function eliminarReporte(int $id): void
    {
        abort_unless(auth()->user()?->hasRole('Admin'), 403, 'No tienes permisos para eliminar reportes.');

        DB::transaction(function () use ($id) {
            $reporte = Report::findOrFail($id);
            $reporte->detalles()->delete();
            $reporte->delete();
        });

        $this->dispatch('swal', [
            'icon' => 'success',
            'title' => 'Reporte eliminado',
            'toast' => true,
            'position' => 'top-end',
            'timer' => 3000,
            'showConfirmButton' => false,
        ]);
    }

    private function resumen(): array
    {
        $agregado = Report::query()
            ->selectRaw('COUNT(*) as reportes, COALESCE(SUM(total), 0) as monto')
            ->first();

        $ultimo = Report::withCount('detalles')
            ->orderByDesc('fecha_registro')
            ->orderByDesc('id')
            ->first();

        return [
            'reportes' => (int) $agregado->reportes,
            'monto' => (float) $agregado->monto,
            'ultimo' => $ultimo,
        ];
    }

    public function render()
    {
        $term = trim($this->search);

        $reportes = Report::withCount('detalles')
            ->when($term !== '', fn($q) => $q->where(fn($q) => $q
                ->where('mes', 'like', "%{$term}%")
                ->orWhere('fecha_registro', 'like', "%{$term}%")))
            ->orderByDesc('fecha_registro')
            ->orderByDesc('id')
            ->paginate(15);

        return view('livewire.report-recargas', [
            'reportes' => $reportes,
            'resumen' => $this->resumen(),
            'esAdmin' => auth()->user()?->hasRole('Admin') ?? false,
        ]);
    }
}
