<?php

namespace App\Livewire;

use App\Models\SolicitudDesvinculacion;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ShowDesvinculacion extends Component
{
    use AuthorizesRequests;

    #[Locked]
    public SolicitudDesvinculacion $solicitud;

    public function mount(SolicitudDesvinculacion $solicitud): void
    {
        $this->authorize('view', $solicitud);
        $this->solicitud = $solicitud;
    }

    /** Talento Humano marca/desmarca la devolución de credencial o uniforme. */
    public function alternar(string $campo): void
    {
        $this->authorize('gestionarTalentoHumano', $this->solicitud);

        if (!in_array($campo, ['devolver_credencial', 'devolver_uniforme'], true)) {
            return;
        }

        $this->solicitud->update([$campo => !$this->solicitud->{$campo}]);

        $etiqueta = $campo === 'devolver_credencial' ? 'Credencial' : 'Uniformes';
        $this->notificar('success', $etiqueta . ($this->solicitud->{$campo} ? ' marcada como entregada' : ' marcada como pendiente'));
    }

    public function eliminar()
    {
        $this->authorize('delete', $this->solicitud);

        // El modelo elimina detalle, descuentos y comprobante en su evento "deleting"
        DB::transaction(fn() => $this->solicitud->delete());

        session()->flash('swal', ['icon' => 'success', 'title' => 'Solicitud eliminada']);

        return $this->redirectRoute('admin.desvinculacion.index');
    }

    private function notificar(string $icono, string $titulo, string $texto = ''): void
    {
        $payload = ['icon' => $icono, 'title' => $titulo, 'text' => $texto];

        if ($icono === 'success') {
            $payload += ['toast' => true, 'position' => 'top-end', 'timer' => 2500, 'showConfirmButton' => false];
        }

        $this->dispatch('swal', $payload);
    }

    public function render()
    {
        $this->solicitud->loadMissing([
            'user:id,name,cedula,email',
            'cuadrilla:id,cua_nombre',
            'descuentos:id,solicitud_id,concepto,valor',
        ]);

        $equipos = $this->solicitud->equiposParaMostrar();

        return view('livewire.show-desvinculacion', [
            'equipos' => $equipos,
            'hayDisposicion' => $this->solicitud->equiposDetalle->isNotEmpty(),
            'totalDescuentos' => (float) $this->solicitud->descuentos->sum('valor'),
        ]);
    }
}
