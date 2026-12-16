<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class TrasladoIndumentariaRequest extends MovimientoIndumentariaRequest
{
    public function rules(): array
    {
        return [
            // El origen debe ser una bodega del usuario; el destino puede ser cualquiera.
            'ubicacion_origen_id'  => $this->reglaUbicacion(),
            'ubicacion_destino_id' => ['required', 'integer', Rule::exists('ubicaciones', 'id'), 'different:ubicacion_origen_id'],
            'fecha'                => ['required', 'date', 'before_or_equal:today'],
        ] + $this->reglasItems();
    }

    public function attributes(): array
    {
        return parent::attributes() + [
            'ubicacion_origen_id'  => 'bodega de origen',
            'ubicacion_destino_id' => 'bodega de destino',
        ];
    }

    public function messages(): array
    {
        return parent::messages() + [
            'ubicacion_origen_id.in'          => 'Selecciona una bodega de origen válida.',
            'ubicacion_destino_id.different'  => 'El destino debe ser distinto del origen.',
            'fecha.before_or_equal'           => 'La fecha del traslado no puede ser futura.',
        ];
    }
}
