<?php

namespace App\Livewire\Concerns;

use App\Models\Vehiculo;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;


trait EditaVehiculo
{
    public $modalEditarVehiculo = false;
    public $vehiculoId;
    public $placa;
    public $marca;
    public $modelo;
    public $color;
    public $fecha_matriculacion;

    public function editar($vehiculoId)
    {
        $this->resetValidation();

        $vehiculo = Vehiculo::findOrFail($vehiculoId);

        $this->authorize('update', $vehiculo);

        $this->vehiculoId          = $vehiculo->id;
        $this->placa               = $vehiculo->placa;
        $this->marca               = $vehiculo->marca;
        $this->modelo              = $vehiculo->modelo;
        $this->color               = $vehiculo->color;
        $this->fecha_matriculacion = optional($vehiculo->fecha_matriculacion)->format('Y-m-d');

        $this->modalEditarVehiculo = true;
    }

    public function actualizar()
    {
        $vehiculo = Vehiculo::findOrFail($this->vehiculoId);

        $this->authorize('update', $vehiculo);

        $this->placa = strtoupper(trim($this->placa));

        $datos = $this->validate([
            'placa'               => ['required', 'string', 'max:20', Rule::unique('vehiculos', 'placa')->ignore($this->vehiculoId)],
            'marca'               => ['required', 'string', 'max:100'],
            'modelo'              => ['required', 'string', 'max:100'],
            'color'               => ['nullable', 'string', 'max:50'],
            'fecha_matriculacion' => ['nullable', 'date'],
        ], [], [
            'fecha_matriculacion' => 'fecha de matriculación',
        ]);

        $fechaAnterior = optional($vehiculo->fecha_matriculacion)->format('Y-m-d');

        $vehiculo->update($datos);
        if ($fechaAnterior !== $this->fecha_matriculacion) {
            DB::table('notifications')
                ->where('data->vehiculo_id', $vehiculo->id)
                ->whereNull('read_at')
                ->update(['read_at' => now()]);
        }

        $this->reset(['modalEditarVehiculo', 'vehiculoId', 'placa', 'marca', 'modelo', 'color', 'fecha_matriculacion']);

        session()->flash('message', "Vehículo {$vehiculo->placa} actualizado correctamente.");
    }
}
