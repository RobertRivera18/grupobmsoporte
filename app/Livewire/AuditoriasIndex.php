<?php

namespace App\Livewire;

use App\Models\Auditoria;
use App\Models\AuditoriaProceso;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

class AuditoriasIndex extends Component
{
    #[Url(except: '')] public string $anio = '';
    #[Url(except: '')] public string $estado = '';

    public function limpiarFiltros(): void
    {
        $this->reset(['anio', 'estado']);
    }

    #[Computed]
    public function anios(): array
    {
        return Auditoria::query()->distinct()->orderByDesc('anio')->pluck('anio')->all();
    }

    #[Computed]
    public function resumen(): array
    {
        $porEstado = Auditoria::toBase()->selectRaw('estado, COUNT(*) as total')->groupBy('estado')->pluck('total', 'estado');

        $procesos = AuditoriaProceso::toBase()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(EXISTS (SELECT 1 FROM informes_auditoria i WHERE i.auditoria_proceso_id = auditoria_proceso.id)) as con_informe')
            ->selectRaw('COUNT(DISTINCT area_id) as areas')
            ->first();

        return [
            'total'       => (int) $porEstado->sum(),
            'por_estado'  => $porEstado->map(fn ($v) => (int) $v)->all(),
            'procesos'    => (int) $procesos->total,
            'con_informe' => (int) $procesos->con_informe,
            'areas'       => (int) $procesos->areas,
            'proxima'     => Auditoria::where('estado', '!=', 'cerrada')
                ->whereDate('fecha_fin', '>=', today())
                ->orderBy('fecha_inicio')
                ->first(),
        ];
    }

    public function eliminar(int $id): void
    {
        $auditoria = Auditoria::find($id);

        if (!$auditoria) {
            $this->toast('error', 'La auditoría ya no existe.');

            return;
        }

        $this->authorize('delete', $auditoria);

        // Los eventos de los modelos eliminan procesos, informes y hallazgos.
        DB::transaction(fn () => $auditoria->delete());

        unset($this->resumen, $this->anios);
        $this->toast('success', "Auditoría {$auditoria->anio} eliminada.");
    }

    private function toast(string $icon, string $title): void
    {
        $this->dispatch('toast', icon: $icon, title: $title);
    }

    public function render()
    {
        $auditorias = Auditoria::query()
            ->withCount(['procesos', 'informes'])
            ->when($this->anio !== '', fn ($q) => $q->where('anio', $this->anio))
            ->when($this->estado !== '', fn ($q) => $q->where('estado', $this->estado))
            ->orderByDesc('fecha_inicio')
            ->get();

        return view('livewire.auditorias-index', [
            'auditorias' => $auditorias,
            'hayFiltros' => $this->anio !== '' || $this->estado !== '',
        ]);
    }
}
