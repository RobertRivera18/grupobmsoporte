<?php

namespace App\Livewire;

use App\Models\SalidaEquipo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ShowSalidaEquipos extends Component
{
    #[Locked]
    public SalidaEquipo $salidaequipo;

    public bool $mostrarModalRechazo = false;
    public string $motivo_rechazo = '';

    public function mount(SalidaEquipo $salidaequipo): void
    {
        abort_unless($salidaequipo->puedeVer(Auth::user()), 403);

        $this->salidaequipo = $salidaequipo;
    }

    public function abrirModalRechazo(): void
    {
        $this->autorizarRevision();
        $this->reset('motivo_rechazo');
        $this->resetValidation();
        $this->mostrarModalRechazo = true;
    }

    public function aprobar(): void
    {
        $this->cambiarEstado(SalidaEquipo::APROBADO, 'Solicitud aprobada', [
            'aprobado_por' => Auth::id(),
            'fecha_aprobacion' => now(),
        ]);
    }

    public function confirmarRechazo(): void
    {
        $this->motivo_rechazo = trim($this->motivo_rechazo);
        $this->validate(
            ['motivo_rechazo' => 'required|string|min:5|max:1000'],
            [
                'motivo_rechazo.required' => 'Indica el motivo del rechazo.',
                'motivo_rechazo.min' => 'El motivo debe tener al menos :min caracteres.',
            ]
        );

        $this->cambiarEstado(SalidaEquipo::RECHAZADO, 'Solicitud rechazada', [
            'motivo_rechazo' => $this->motivo_rechazo,
            'aprobado_por' => Auth::id(),
            'fecha_aprobacion' => now(),
        ]);

        $this->mostrarModalRechazo = false;
    }

    public function marcarEntregado(): void
    {
        $this->cambiarEstado(SalidaEquipo::ENTREGADO, 'Salida registrada', ['fecha_entrega' => now()]);
    }

    public function marcarDevuelto(): void
    {
        $this->cambiarEstado(SalidaEquipo::DEVUELTO, 'Devolución registrada', ['fecha_devolucion' => now()]);
    }

    /* ---------------- Auxiliares ---------------- */

    private function autorizarRevision(): void
    {
        abort_unless(SalidaEquipo::esRevisor(Auth::user()), 403);
    }

    private function cambiarEstado(string $destino, string $mensaje, array $extra = []): void
    {
        $this->autorizarRevision();

        $aplicado = DB::transaction(function () use ($destino, $extra) {
            // Relee con bloqueo: otro revisor pudo cambiar el estado mientras tanto
            $salida = SalidaEquipo::lockForUpdate()->find($this->salidaequipo->id);

            if (!$salida || !$salida->puedePasarA($destino)) {
                return false;
            }

            $salida->update(['estado' => $destino] + $extra);

            return true;
        });

        $this->salidaequipo->refresh();

        $aplicado
            ? $this->notificar('success', $mensaje)
            : $this->notificar('warning', 'La solicitud ya fue procesada', 'Su estado actual es: ' . $this->salidaequipo->etiqueta_estado . '.');
    }

    private function notificar(string $icono, string $titulo, string $texto = ''): void
    {
        $payload = ['icon' => $icono, 'title' => $titulo, 'text' => $texto];

        if ($icono === 'success') {
            $payload += ['toast' => true, 'position' => 'top-end', 'timer' => 3000, 'showConfirmButton' => false];
        }

        $this->dispatch('swal', $payload);
    }

    public function render()
    {
        $this->salidaequipo->loadMissing([
            'equipo:id,nombre,marca,modelo,serie',
            'user:id,name,email,cedula',
            'aprobador:id,name',
        ]);

        return view('livewire.show-salida-equipos', [
            'esRevisor' => SalidaEquipo::esRevisor(Auth::user()),
        ]);
    }
}
