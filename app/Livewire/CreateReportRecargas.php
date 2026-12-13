<?php

namespace App\Livewire;

use App\Livewire\Concerns\SeleccionaCuadrillas;
use App\Models\Cuadrilla;
use App\Models\Report;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class CreateReportRecargas extends Component
{
    use SeleccionaCuadrillas;

    public function mount(): void
    {
        $this->autorizar();
    }

    private function autorizar(): void
    {
        abort_unless(auth()->user()?->hasRole('Admin'), 403, 'No tienes permisos para crear reportes.');
    }

    protected function cuadrillasBase(): Builder
    {
        return Cuadrilla::query()->conLineaActiva();
    }

    public function generarReporte()
    {
        $this->autorizar();

        // Solo se aceptan cuadrillas elegibles (evita IDs manipulados desde el cliente).
        $ids = $this->cuadrillasBase()->whereIn('id', $this->idsSeleccionados())->pluck('id');

        if ($ids->isEmpty()) {
            $this->dispatch('swal', [
                'icon' => 'warning',
                'title' => 'Atención',
                'text' => 'Debes seleccionar al menos una cuadrilla.',
            ]);
            return;
        }

        DB::transaction(function () use ($ids) {
            $reporte = Report::create([
                'mes' => now()->translatedFormat('F Y'),
                'total' => Report::calcularTotal($ids->count()),
                'fecha_registro' => now()->toDateString(),
            ]);

            // Un solo INSERT para todos los detalles.
            $reporte->cuadrillas()->attach(
                $ids->mapWithKeys(fn($id) => [$id => ['valor_recarga' => Report::VALOR_RECARGA]])->all()
            );
        });

        session()->flash('swal', [
            'icon' => 'success',
            'title' => '¡Bien hecho!',
            'text' => 'Reporte creado con éxito',
            'position' => 'top-end',
            'toast' => true,
            'timer' => 3000,
            'showConfirmButton' => false,
        ]);

        return $this->redirectRoute('admin.reportes.index');
    }

    public function render()
    {
        $cuadrillas = $this->cuadrillasFiltradas()->conDatosRecarga()->get();
        $cantidad = count($this->idsSeleccionados());

        return view('livewire.create-report-recargas', [
            'cuadrillas' => $cuadrillas,
            'conteo' => $this->conteoPorCiudad(),
            'estadoHeader' => $this->estadoSeleccionVisible($cuadrillas),
            'cantidad' => $cantidad,
            'valorRecarga' => Report::VALOR_RECARGA,
            'total' => Report::calcularTotal($cantidad),
            'periodo' => now()->translatedFormat('F Y'),
        ]);
    }
}
