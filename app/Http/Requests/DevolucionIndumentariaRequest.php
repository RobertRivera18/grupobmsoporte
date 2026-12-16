<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class DevolucionIndumentariaRequest extends MovimientoIndumentariaRequest
{
    public function rules(): array
    {
        return [
            'user_id'                => ['required', 'integer', Rule::exists('users', 'id')],
            'ubicacion_id'           => $this->reglaUbicacion(),
            'fecha_devolucion'       => ['required', 'date', 'before_or_equal:today'],
            'items.*.reutilizable'   => ['required', 'integer', 'min:0'],
        ] + $this->reglasItems(conTipo: false);
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            foreach ((array) $this->input('items', []) as $i => $item) {
                if ((int) ($item['reutilizable'] ?? 0) > (int) ($item['cantidad'] ?? 0)) {
                    $validator->errors()->add("items.{$i}.reutilizable", 'Los reutilizables no pueden superar la cantidad devuelta.');
                }
            }
        }];
    }

    public function attributes(): array
    {
        return parent::attributes() + ['items.*.reutilizable' => 'reutilizables', 'fecha_devolucion' => 'fecha'];
    }

    public function messages(): array
    {
        return parent::messages() + [
            'fecha_devolucion.before_or_equal' => 'La fecha de devolución no puede ser futura.',
        ];
    }
}
