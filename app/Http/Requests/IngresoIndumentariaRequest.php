<?php

namespace App\Http\Requests;

class IngresoIndumentariaRequest extends MovimientoIndumentariaRequest
{
    public function rules(): array
    {
        return ['ubicacion_id' => $this->reglaUbicacion()] + $this->reglasItems(conTipo: false);
    }
}
