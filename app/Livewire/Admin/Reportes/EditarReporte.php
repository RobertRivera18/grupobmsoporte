<?php

namespace App\Livewire\Admin\Reportes;

use App\Livewire\Concerns\SeleccionaCuadrillas;
use App\Models\Cuadrilla;
use App\Models\Report;
use App\Services\ExcelRecargasService;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Livewire\Component;

class EditarReporte extends Component
{
    use SeleccionaCuadrillas {
        toggleVisibles as protected toggleVisiblesBase;
        deseleccionarTodas as protected deseleccionarTodasBase;
    }

    #[Locked]
    public Report $reporte;

    #[Locked]
    public string $rol = '';

    /** Reporte de un mes cerrado y el usuario no es Admin. */
    #[Locked]
    public bool $soloLectura = false;

    /** Estado guardado, para mostrar los cambios pendientes. */
    #[Locked]
    public array $originales = [];

    #[Locked]
    public array $observacionesOriginales = [];

    public bool $soloSeleccionadas = false;

    /** @var array<int,?string> cuadrilla_id => observación */
    public array $observaciones = [];

    public function mount(Report $reporte): void
    {
        $this->reporte = $reporte;
        $this->rol = auth()->user()->getRoleNames()->first() ?? '';
        $this->soloLectura = !$reporte->puedeEditar(auth()->user());
        $this->soloSeleccionadas = $this->soloLectura; // en lectura se muestran solo las incluidas

        $detalles = $reporte->detalles()->get(['cuadrilla_id', 'observacion']);

        $this->originales = $detalles->pluck('cuadrilla_id')->map(fn($id) => (int) $id)->all();
        $this->seleccionadas = array_map('strval', $this->originales);
        $this->observaciones = $this->observacionesOriginales = $detalles->pluck('observacion', 'cuadrilla_id')->all();
    }

    protected function cuadrillasBase(): Builder
    {
        // Incluye las que ya están en el reporte aunque hoy no tengan línea activa.
        return Cuadrilla::query()
            ->where(fn($q) => $q->conLineaActiva()->orWhereIn('id', $this->originales))
            ->visiblesParaRol($this->rol);
    }

    protected function cuadrillasFiltradas(): Builder
    {
        return $this->cuadrillasBase()
            ->buscarRecarga($this->search)
            ->when($this->ciudad !== '', fn($q) => $q->where('cua_ciudad', (int) $this->ciudad))
            ->when($this->soloSeleccionadas, fn($q) => $q->whereIn('id', $this->idsSeleccionados()))
            ->orderBy('cua_ciudad')
            ->orderBy('cua_nombre');
    }

    public function limpiarFiltros(): void
    {
        $this->reset('search', 'ciudad', 'soloSeleccionadas');
    }

    /* ---------- Bloqueo de cambios en reportes de meses cerrados ---------- */

    private function exigirEditable(): void
    {
        abort_if($this->soloLectura, 403, 'Solo puedes modificar el reporte del mes en curso.');
    }

    public function updating($propiedad): void
    {
        if (str_starts_with($propiedad, 'seleccionadas') || str_starts_with($propiedad, 'observaciones')) {
            $this->exigirEditable();
        }
    }

    public function toggleVisibles(): void
    {
        $this->exigirEditable();
        $this->toggleVisiblesBase();
    }

    public function deseleccionarTodas(): void
    {
        $this->exigirEditable();
        $this->deseleccionarTodasBase();
    }

    public function descartarCambios(): void
    {
        $this->exigirEditable();
        $this->seleccionadas = array_map('strval', $this->originales);
        $this->observaciones = $this->observacionesOriginales;
    }

    public function getPuedeEditarObservacionesProperty(): bool
    {
        return !$this->soloLectura && array_key_exists($this->rol, Cuadrilla::CIUDAD_POR_ROL);
    }

    public function generarExcel(ExcelRecargasService $service)
    {
        if (empty($this->seleccionadas)) {
            $this->dispatch('swal', [
                'icon'  => 'warning',
                'title' => 'Atención',
                'text'  => 'Debe seleccionar al menos una cuadrilla para generar el Excel.',
            ]);
            return;
        }

        try {
            return $service->generar($this->idsSeleccionados());
        } catch (\Throwable $e) {
            report($e);

            $this->dispatch('swal', [
                'icon'  => 'error',
                'title' => 'Error',
                'text'  => 'No fue posible generar el Excel: ' . $e->getMessage(),
            ]);
        }
    }

    private function cambios(): array
    {
        $actuales = $this->idsSeleccionados();

        $observacionesEditadas = collect($actuales)
            ->intersect($this->originales)
            ->filter(fn($id) => trim((string) ($this->observaciones[$id] ?? '')) !== trim((string) ($this->observacionesOriginales[$id] ?? '')))
            ->count();

        return [
            'agregadas' => count(array_diff($actuales, $this->originales)),
            'quitadas' => count(array_diff($this->originales, $actuales)),
            'observaciones' => $observacionesEditadas,
        ];
    }

    public function render()
    {
        $cuadrillas = $this->cuadrillasFiltradas()->conDatosRecarga()->get();
        $cambios = $this->cambios();
        $cantidad = count($this->idsSeleccionados());

        return view('livewire.admin.reportes.editar-reporte', [
            'cuadrillas'   => $cuadrillas,
            'conteo'       => $this->conteoPorCiudad(),
            'estadoHeader' => $this->estadoSeleccionVisible($cuadrillas),
            'cantidad'     => $cantidad,
            'cambios'      => $cambios,
            'hayCambios'   => array_sum($cambios) > 0,
            'valorRecarga' => Report::VALOR_RECARGA,
            'total'        => Report::calcularTotal($cantidad),
        ]);
    }
}
