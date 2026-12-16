<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class EntregaIndumentariaRequest extends MovimientoIndumentariaRequest
{
    public function rules(): array
    {
        return [
            'user_id'       => ['required', 'integer', Rule::exists('users', 'id')],
            'ubicacion_id'  => $this->reglaUbicacion(),
            'fecha_entrega' => ['required', 'date', 'before_or_equal:today'],
        ] + $this->reglasItems();
    }

    public function messages(): array
    {
        return parent::messages() + [
            'fecha_entrega.before_or_equal' => 'La fecha de entrega no puede ser futura.',
        ];
    }
}
